<?php

declare(strict_types=1);

namespace App\Actions\Visits;

use App\Enums\VisitSource;
use App\Exceptions\ActiveVisitAlreadyExistsException;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class RegisterVisit
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(
        int $patientId,
        int $poliId,
        ?int $doctorId,
        string $visitDate,
        bool $privacyConsent,
        User $actor,
    ): Visit {
        Gate::forUser($actor)->authorize('create', Visit::class);

        if (! $privacyConsent) {
            throw new InvalidArgumentException('Persetujuan pemberitahuan privasi wajib diberikan.');
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $visitDate);
        } catch (\Throwable) {
            throw new InvalidArgumentException('Tanggal kunjungan tidak valid.');
        }

        if ($date === null || $date->toDateString() !== $visitDate || $date->isBefore(today())) {
            throw new InvalidArgumentException('Tanggal kunjungan tidak valid.');
        }

        $dayOfWeek = $date->dayOfWeek;
        $activeKey = Visit::activeKeyFor($patientId, $poliId, $visitDate);

        try {
            return DB::transaction(function () use (
                $activeKey,
                $actor,
                $dayOfWeek,
                $doctorId,
                $patientId,
                $poliId,
                $visitDate,
            ): Visit {
                $patient = Patient::query()->whereKey($patientId)->lockForUpdate()->firstOrFail();
                Poli::query()->whereKey($poliId)->where('is_active', true)->firstOrFail();

                if (Visit::query()
                    ->where('patient_id', $patientId)
                    ->where('poli_id', $poliId)
                    ->where('visit_date', $visitDate)
                    ->whereNull('cancelled_at')
                    ->exists()) {
                    throw new ActiveVisitAlreadyExistsException;
                }

                if ($doctorId !== null && (! Doctor::query()->whereKey($doctorId)->where('is_active', true)->exists()
                    || ! DoctorSchedule::query()
                        ->where('doctor_id', $doctorId)
                        ->where('poli_id', $poliId)
                        ->where('day_of_week', $dayOfWeek)
                        ->where('is_active', true)
                        ->exists())) {
                    throw new InvalidArgumentException('Dokter tidak tersedia pada poli dan tanggal tersebut.');
                }

                $patient->forceFill(['consent_at' => now()])->save();
                $this->auditLogger->record('patient.updated', $actor, $patient, ['consent_at']);

                $visit = Visit::query()->create([
                    'patient_id' => $patientId,
                    'poli_id' => $poliId,
                    'doctor_id' => $doctorId,
                    'visit_date' => $visitDate,
                    'source' => VisitSource::Counter,
                    'created_by' => $actor->getKey(),
                    'active_key' => $activeKey,
                ]);

                $this->auditLogger->record('visit.created', $actor, $visit, ['patient_id', 'poli_id', 'visit_date', 'source']);

                // Penerbitan tiket antrean dikerjakan oleh alur Prompt 4.
                return $visit;
            }, attempts: 3);
        } catch (QueryException $exception) {
            if (Visit::query()->where('active_key', $activeKey)->exists()) {
                throw new ActiveVisitAlreadyExistsException;
            }

            throw $exception;
        }
    }
}
