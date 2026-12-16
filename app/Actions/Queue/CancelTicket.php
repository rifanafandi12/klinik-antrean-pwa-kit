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

class CancelTicket
{
    public function __construct(
        private readonly TicketStateMachine $stateMachine,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(QueueTicket $ticket, User $actor): QueueTicket
    {
        Gate::forUser($actor)->authorize('cancel', $ticket);

        return DB::transaction(function () use ($actor, $ticket): QueueTicket {
            $locked = QueueTicket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
            $this->stateMachine->transition($locked, TicketStatus::Cancelled);
            $locked->save();
            $locked->visit()->update(['cancelled_at' => now('Asia/Jakarta'), 'active_key' => null]);
            $this->auditLogger->record('ticket.status_changed', $actor, $locked, ['status']);

            return $locked;
        }, attempts: 3);
    }
}
