<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\QueueTicket;
use App\Models\Visit;
use App\Services\TicketNumberAllocator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<QueueTicket> */
class QueueTicketFactory extends Factory
{
    protected $model = QueueTicket::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $visit = Visit::factory()->create();
        $queueDate = substr((string) $visit->getRawOriginal('visit_date'), 0, 10);
        $number = app(TicketNumberAllocator::class)->allocate($visit->poli_id, $queueDate);
        $poli = $visit->poli()->firstOrFail();

        return [
            'visit_id' => $visit->getKey(),
            'poli_id' => $visit->poli_id,
            'queue_date' => $queueDate,
            'number' => $number,
            'code' => $poli->code.'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
            'status' => TicketStatus::Waiting,
            'priority' => 0,
            'public_token' => Str::random(40),
            'call_count' => 0,
            'registered_at' => now('Asia/Jakarta'),
        ];
    }
}
