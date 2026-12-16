<?php

declare(strict_types=1);

namespace App\Actions\Queue;

use App\Enums\TicketStatus;
use App\Models\Counter;
use App\Models\QueueTicket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TicketStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CallTicket
{
    public function __construct(
        private readonly TicketStateMachine $stateMachine,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(QueueTicket $ticket, int $counterId, User $actor): QueueTicket
    {
        Gate::forUser($actor)->authorize('call', $ticket);

        return DB::transaction(function () use ($actor, $counterId, $ticket): QueueTicket {
            $locked = QueueTicket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
            $counter = Counter::query()
                ->whereKey($counterId)
                ->where('is_active', true)
                ->where(fn ($query) => $query->where('poli_id', $locked->poli_id)->orWhereNull('poli_id'))
                ->first();

            if ($counter === null) {
                throw ValidationException::withMessages(['counterId' => 'Loket tidak aktif atau tidak melayani poli ini.']);
            }

            if ($locked->call_count >= 255) {
                throw ValidationException::withMessages(['queue' => 'Batas jumlah pemanggilan tiket ini tercapai.']);
            }

            $this->stateMachine->transition($locked, TicketStatus::Called);
            $locked->forceFill([
                'call_count' => $locked->call_count + 1,
                'counter_id' => $counter->getKey(),
                'called_at' => $locked->called_at ?? now('Asia/Jakarta'),
            ])->save();

            $this->auditLogger->record('ticket.called', $actor, $locked, ['call_count', 'counter_id', 'called_at']);
            $this->auditLogger->record('ticket.status_changed', $actor, $locked, ['status']);

            return $locked;
        }, attempts: 3);
    }
}
