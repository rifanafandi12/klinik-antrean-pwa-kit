<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VisitSource;
use Database\Factories\VisitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property int $patient_id
 * @property int $poli_id
 * @property int|null $doctor_id
 * @property Carbon|string $visit_date
 * @property VisitSource $source
 * @property int|null $created_by
 * @property Carbon|null $cancelled_at
 * @property string|null $active_key
 */
#[Fillable([
    'patient_id', 'poli_id', 'doctor_id', 'visit_date', 'source', 'created_by', 'cancelled_at', 'active_key',
])]
class Visit extends Model
{
    /** @use HasFactory<VisitFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'source' => VisitSource::class,
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public static function activeKeyFor(int $patientId, int $poliId, string $visitDate): string
    {
        $key = config('patients.hash_key');

        if (! is_string($key) || strlen($key) < 32 || hash_equals((string) config('app.key'), $key)) {
            throw new LogicException('Kunci pencarian pasien belum dikonfigurasi dengan benar.');
        }

        return hash_hmac('sha256', 'active-visit:v1|'.$patientId.'|'.$poliId.'|'.$visitDate, $key);
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<Poli, $this> */
    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class);
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasOne<QueueTicket, $this> */
    public function ticket(): HasOne
    {
        return $this->hasOne(QueueTicket::class);
    }
}
