<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TicketStatus;
use Database\Factories\QueueTicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $visit_id
 * @property int $poli_id
 * @property Carbon|string $queue_date
 * @property int $number
 * @property string $code
 * @property TicketStatus $status
 * @property int $priority
 * @property string $public_token
 * @property int $call_count
 * @property int|null $counter_id
 * @property Carbon|null $registered_at
 * @property Carbon|null $called_at
 * @property Carbon|null $served_at
 * @property Carbon|null $finished_at
 */
#[Fillable([
    'visit_id', 'poli_id', 'queue_date', 'number', 'code', 'status', 'priority',
    'public_token', 'call_count', 'counter_id', 'registered_at', 'called_at', 'served_at', 'finished_at',
])]
#[Hidden(['visit_id', 'public_token'])]
class QueueTicket extends Model
{
    /** @use HasFactory<QueueTicketFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'status' => TicketStatus::class,
            'priority' => 'integer',
            'call_count' => 'integer',
            'registered_at' => 'immutable_datetime',
            'called_at' => 'immutable_datetime',
            'served_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    /** @return BelongsTo<Poli, $this> */
    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class);
    }

    /** @return BelongsTo<Counter, $this> */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }
}
