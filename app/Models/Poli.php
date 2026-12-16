<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PoliFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property int $id */
#[Fillable(['code', 'name', 'is_active', 'daily_quota'])]
class Poli extends Model
{
    /** @use HasFactory<PoliFactory> */
    use HasFactory;

    protected $table = 'polis';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'daily_quota' => 'integer'];
    }

    /** @return HasMany<Counter, $this> */
    public function counters(): HasMany
    {
        return $this->hasMany(Counter::class);
    }

    /** @return HasMany<DoctorSchedule, $this> */
    public function doctorSchedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    /** @return HasMany<QueueTicket, $this> */
    public function queueTickets(): HasMany
    {
        return $this->hasMany(QueueTicket::class);
    }
}
