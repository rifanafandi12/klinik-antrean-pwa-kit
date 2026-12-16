<?php

declare(strict_types=1);

namespace App\Actions\Queue;

use App\Enums\TicketStatus;
use App\Models\QueueTicket;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use App\Services\AuditLogger;
use App\Services\TicketStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RecallTicket
{
    public function __construct(
        private readonly TicketStateMachine $stateMachine,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(QueueTicket $ticket, User $actor): QueueTicket
    {
        Gate::forUser($actor)->authorize('recall', $ticket);

        return DB::transaction(function () use ($actor, $ticket): QueueTicket {
            $locked = QueueTicket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
            $configuredLimit = Setting::query()->where('key', 'max_recall')->where('is_active', true)->value('value');
            $maxRecall = is_numeric($configuredLimit) ? max(1, min(255, (int) $configuredLimit)) : 3;
            $to = $locked->call_count >= $maxRecall ? TicketStatus::NoShow : TicketStatus::Waiting;

            $this->stateMachine->transition($locked, $to);
            $locked->counter_id = null;
            $locked->save();

            if ($to === TicketStatus::NoShow) {
                Visit::query()->whereKey($locked->visit_id)->update(['active_key' => null]);
            }

            $this->auditLogger->record('ticket.status_changed', $actor, $locked, ['status', 'counter_id', 'call_count']);

            return $locked;
        }, attempts: 3);
    }
}
