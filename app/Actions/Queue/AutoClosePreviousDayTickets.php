<?php

declare(strict_types=1);

namespace App\Actions\Queue;

use App\Enums\TicketStatus;
use App\Models\QueueTicket;
use App\Models\Visit;
use App\Services\AuditLogger;
use App\Services\TicketStateMachine;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AutoClosePreviousDayTickets
{
    public function __construct(
        private readonly TicketStateMachine $stateMachine,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(): int
    {
        $previousDay = now('Asia/Jakarta')->subDay()->toDateString();
        $closedCount = 0;

        $query = QueueTicket::query()
            ->select(['id', 'visit_id', 'status', 'called_at'])
            ->whereIn('status', [TicketStatus::Waiting, TicketStatus::Called, TicketStatus::Serving])
            ->orderBy('id');

        if (DB::connection()->getDriverName() === 'sqlite') {
            $query->whereRaw('date(queue_date) = ?', [$previousDay]);
        } else {
            $query->where('queue_date', $previousDay);
        }

        $query->chunkById(
            100,
            /** @param Collection<int, QueueTicket> $tickets */
            function (Collection $tickets) use (&$closedCount): void {
                foreach ($tickets as $candidate) {
                    $closed = DB::transaction(function () use ($candidate): bool {
                        $ticket = QueueTicket::query()
                            ->select(['id', 'visit_id', 'status', 'called_at'])
                            ->whereKey($candidate->getKey())
                            ->lockForUpdate()
                            ->first();
                        if (! $ticket instanceof QueueTicket || ! in_array($ticket->status, [
                            TicketStatus::Waiting,
                            TicketStatus::Called,
                            TicketStatus::Serving,
                        ], true)) {
                            return false;
                        }

                        $wasCalled = $ticket->called_at !== null
                            || in_array($ticket->status, [TicketStatus::Called, TicketStatus::Serving], true);
                        $targetStatus = $wasCalled ? TicketStatus::NoShow : TicketStatus::Cancelled;
                        $this->stateMachine->transition($ticket, $targetStatus);
                        $ticket->save();

                        $visit = Visit::query()->whereKey($ticket->visit_id)->lockForUpdate()->firstOrFail();
                        if ($targetStatus === TicketStatus::Cancelled) {
                            $visit->forceFill([
                                'cancelled_at' => now('Asia/Jakarta'),
                                'active_key' => null,
                            ])->save();
                        } else {
                            $visit->forceFill(['active_key' => null])->save();
                        }

                        $this->auditLogger->record('ticket.auto_closed', null, $ticket, ['status']);
                        $this->auditLogger->record('ticket.status_changed', null, $ticket, ['status']);

                        return true;
                    }, attempts: 3);

                    if ($closed) {
                        $closedCount++;
                    }
                }
            },
        );

        return $closedCount;
    }
}
