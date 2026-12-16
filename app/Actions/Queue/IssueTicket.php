<?php

declare(strict_types=1);

namespace App\Actions\Queue;

use App\Enums\VisitSource;
use App\Models\QueueTicket;
use App\Models\User;
use App\Models\Visit;
use App\Services\AuditLogger;
use App\Services\TicketNumberAllocator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class IssueTicket
{
    public function __construct(
        private readonly TicketNumberAllocator $numberAllocator,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(Visit $visit, ?User $actor): QueueTicket
    {
        if ($actor !== null) {
            Gate::forUser($actor)->authorize('create', Visit::class);
        } elseif ($visit->source !== VisitSource::Online || $visit->created_by !== null) {
            abort(403);
        }

        return DB::transaction(function () use ($actor, $visit): QueueTicket {
            $lockedVisit = Visit::query()->whereKey($visit->getKey())->lockForUpdate()->firstOrFail();
            $existingTicket = QueueTicket::query()->where('visit_id', $lockedVisit->getKey())->first();

            if ($existingTicket !== null) {
                return $existingTicket;
            }

            $rawDate = substr((string) $lockedVisit->getRawOriginal('visit_date'), 0, 10);
            $queueDate = CarbonImmutable::createFromFormat('!Y-m-d', $rawDate, 'Asia/Jakarta');

            if ($queueDate === null || $queueDate->format('Y-m-d') !== $rawDate) {
                throw new \InvalidArgumentException('Tanggal antrean tidak valid.');
            }

            $poli = $lockedVisit->poli()->firstOrFail();
            $number = $this->numberAllocator->allocate($lockedVisit->poli_id, $queueDate->toDateString());
            $ticket = QueueTicket::query()->create([
                'visit_id' => $lockedVisit->getKey(),
                'poli_id' => $lockedVisit->poli_id,
                'queue_date' => $queueDate->toDateString(),
                'number' => $number,
                'code' => $poli->code.'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'status' => 'waiting',
                'priority' => 0,
                'public_token' => Str::random(40),
                'call_count' => 0,
                'registered_at' => now('Asia/Jakarta'),
            ]);

            $this->auditLogger->record('ticket.issued', $actor, $ticket, [
                'poli_id', 'queue_date', 'number', 'code', 'status', 'registered_at',
            ]);

            return $ticket;
        }, attempts: 3);
    }
}
