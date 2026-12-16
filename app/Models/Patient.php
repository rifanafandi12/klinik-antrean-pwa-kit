<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Sex;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $patient_number
 * @property string $full_name
 * @property Carbon|string $birth_date
 * @property Sex|null $sex
 * @property string|null $phone
 * @property string|null $phone_hash
 * @property string|null $nik
 * @property string|null $nik_hash
 * @property Carbon|null $consent_at
 * @property Carbon|null $verified_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'patient_number', 'full_name', 'birth_date', 'sex', 'phone', 'phone_hash', 'nik', 'nik_hash', 'consent_at', 'verified_at',
])]
#[Hidden(['phone', 'phone_hash', 'nik', 'nik_hash'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'sex' => Sex::class,
            'phone' => 'encrypted',
            'nik' => 'encrypted',
            'consent_at' => 'immutable_datetime',
            'verified_at' => 'immutable_datetime',
            'deleted_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<Visit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }
}
