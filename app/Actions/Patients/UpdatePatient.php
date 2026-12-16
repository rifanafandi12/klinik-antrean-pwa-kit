<?php

declare(strict_types=1);

namespace App\Actions\Patients;

use App\Enums\Sex;
use App\Exceptions\DuplicatePatientIdentifierException;
use App\Models\Patient;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PatientIdentifierHasher;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdatePatient
{
    public function __construct(
        private readonly PatientIdentifierHasher $hasher,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{full_name: string, birth_date: string, sex: Sex|string|null, phone?: string|null, nik?: string|null}  $attributes
     */
    public function __invoke(int $patientId, array $attributes, User $actor): Patient
    {
        Gate::forUser($actor)->authorize('manage-patients');

        $normalizedName = trim((string) preg_replace('/\s+/u', ' ', (string) $attributes['full_name']));
        $birthDate = $attributes['birth_date'];
        $sex = $attributes['sex'] instanceof Sex
            ? $attributes['sex']
            : ($attributes['sex'] === null || $attributes['sex'] === '' ? null : Sex::from($attributes['sex']));
        $hasPhone = array_key_exists('phone', $attributes);
        $hasNik = array_key_exists('nik', $attributes);
        $normalizedPhone = $hasPhone ? $this->hasher->normalizePhone($attributes['phone']) : null;
        $normalizedNik = $hasNik ? $this->hasher->normalizeNik($attributes['nik']) : null;
        $phoneHash = $hasPhone ? $this->hasher->phoneHash($normalizedPhone) : null;
        $nikHash = $hasNik ? $this->hasher->nikHash($normalizedNik) : null;

        try {
            return DB::transaction(function () use (
                $actor,
                $hasNik,
                $hasPhone,
                $birthDate,
                $nikHash,
                $normalizedName,
                $normalizedNik,
                $normalizedPhone,
                $patientId,
                $phoneHash,
                $sex,
            ): Patient {
                $patient = Patient::query()->whereKey($patientId)->lockForUpdate()->firstOrFail();
                Gate::forUser($actor)->authorize('update', $patient);
                $date = (string) $birthDate;
                $changedFields = [];

                if ($patient->full_name !== $normalizedName) {
                    $patient->full_name = $normalizedName;
                    $changedFields[] = 'full_name';
                }
                if (Carbon::parse($patient->birth_date)->toDateString() !== $date) {
                    $patient->birth_date = $date;
                    $changedFields[] = 'birth_date';
                }
                if ($patient->sex?->value !== $sex?->value) {
                    $patient->sex = $sex;
                    $changedFields[] = 'sex';
                }
                if ($hasPhone && $patient->phone !== $normalizedPhone) {
                    $patient->phone = $normalizedPhone;
                    $patient->phone_hash = $phoneHash;
                    $changedFields[] = 'phone';
                }
                if ($hasNik && $patient->nik !== $normalizedNik) {
                    if ($nikHash !== null && Patient::withTrashed()
                        ->where('nik_hash', $nikHash)
                        ->where('id', '<>', $patient->id)
                        ->exists()) {
                        throw new DuplicatePatientIdentifierException;
                    }

                    $patient->nik = $normalizedNik;
                    $patient->nik_hash = $nikHash;
                    $changedFields[] = 'nik';
                }

                if ($changedFields === []) {
                    return $patient;
                }

                $patient->save();
                $this->auditLogger->record('patient.updated', $actor, $patient, $changedFields);

                return $patient;
            }, attempts: 3);
        } catch (QueryException $exception) {
            if ($hasNik && $nikHash !== null && Patient::withTrashed()
                ->where('nik_hash', $nikHash)
                ->where('id', '<>', $patientId)
                ->exists()) {
                throw new DuplicatePatientIdentifierException;
            }

            throw $exception;
        }
    }
}
