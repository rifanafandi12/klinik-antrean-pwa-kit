<?php

declare(strict_types=1);

namespace App\Actions\Queue;

use App\Enums\TicketStatus;
use App\Exceptions\ActiveVisitAlreadyExistsException;
use App\Models\Patient;
use App\Models\QueueTicket;
use App\Models\User;
use App\Models\Visit;
use App\Services\AuditLogger;
use App\Services\TicketStateMachine;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RestoreNoShow
{
    public function __construct(
        private readonly TicketStateMachine $stateMachine,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(QueueTicket $ticket, User $actor): QueueTicket
    {
        Gate::forUser($actor)->authorize('restore', $ticket);

        $visit = Visit::query()->whereKey($ticket->visit_id)->firstOrFail();
        $activeKey = Visit::activeKeyFor(
            $visit->patient_id,
            $visit->poli_id,
            substr((string) $visit->getRawOriginal('visit_date'), 0, 10),
        );

        try {
            return DB::transaction(function () use ($activeKey, $actor, $ticket): QueueTicket {
                $locked = QueueTicket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
                $visit = Visit::query()->whereKey($locked->visit_id)->firstOrFail();
                Patient::query()->whereKey($visit->patient_id)->lockForUpdate()->firstOrFail();

                if (Visit::query()->where('active_key', $activeKey)->where('id', '!=', $visit->getKey())->exists()) {
                    throw new ActiveVisitAlreadyExistsException;
                }

                $visit->forceFill(['active_key' => $activeKey])->save();
                $this->stateMachine->transition($locked, TicketStatus::Waiting);
                $locked->forceFill(['call_count' => 0, 'counter_id' => null])->save();
                $this->auditLogger->record('ticket.status_changed', $actor, $locked, ['status', 'counter_id', 'call_count']);

                return $locked;
            }, attempts: 3);
        } catch (QueryException $exception) {
            if (Visit::query()->where('active_key', $activeKey)->where('id', '!=', $ticket->visit_id)->exists()) {
                throw new ActiveVisitAlreadyExistsException;
            }

            throw $exception;
        }
    }
}
