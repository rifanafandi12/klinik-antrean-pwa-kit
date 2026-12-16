<?php

declare(strict_types=1);

namespace App\Actions\Queue;

use App\Enums\TicketStatus;
use App\Models\QueueTicket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TicketStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class FinishTicket
{
    public function __construct(
        private readonly TicketStateMachine $stateMachine,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(QueueTicket $ticket, User $actor): QueueTicket
    {
        Gate::forUser($actor)->authorize('finish', $ticket);

        return DB::transaction(function () use ($actor, $ticket): QueueTicket {
            $locked = QueueTicket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
            $this->stateMachine->transition($locked, TicketStatus::Done);
            $locked->forceFill(['finished_at' => now('Asia/Jakarta')])->save();
            $locked->visit()->update(['active_key' => null]);
            $this->auditLogger->record('ticket.status_changed', $actor, $locked, ['status', 'finished_at']);

            return $locked;
        }, attempts: 3);
    }
}
