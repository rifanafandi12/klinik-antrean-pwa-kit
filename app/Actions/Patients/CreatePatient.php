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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

class CreatePatient
{
    public function __construct(
        private readonly PatientIdentifierHasher $hasher,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function __invoke(
        string $fullName,
        string $birthDate,
        ?Sex $sex,
        ?string $phone,
        ?string $nik,
        bool $consented,
        User $actor,
    ): Patient {
        Gate::forUser($actor)->authorize('create', Patient::class);

        if (! $consented) {
            throw new InvalidArgumentException('Persetujuan pemberitahuan privasi wajib diberikan.');
        }

        $normalizedName = trim((string) preg_replace('/\s+/u', ' ', $fullName));
        $normalizedPhone = $this->hasher->normalizePhone($phone);
        $normalizedNik = $this->hasher->normalizeNik($nik);
        $phoneHash = $this->hasher->phoneHash($normalizedPhone);
        $nikHash = $this->hasher->nikHash($normalizedNik);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $patientNumber = 'P-'.Str::upper(Str::random(18));

            try {
                return DB::transaction(function () use (
                    $actor,
                    $birthDate,
                    $nikHash,
                    $normalizedName,
                    $normalizedNik,
                    $normalizedPhone,
                    $patientNumber,
                    $phoneHash,
                    $sex,
                ): Patient {
                    $patient = Patient::query()->create([
                        'patient_number' => $patientNumber,
                        'full_name' => $normalizedName,
                        'birth_date' => $birthDate,
                        'sex' => $sex,
                        'phone' => $normalizedPhone,
                        'phone_hash' => $phoneHash,
                        'nik' => $normalizedNik,
                        'nik_hash' => $nikHash,
                        'consent_at' => now(),
                    ]);

                    $this->auditLogger->record(
                        'patient.created',
                        $actor,
                        $patient,
                        ['full_name', 'birth_date', 'sex', 'phone', 'nik'],
                    );

                    return $patient;
                }, attempts: 3);
            } catch (QueryException $exception) {
                if ($nikHash !== null && Patient::withTrashed()->where('nik_hash', $nikHash)->exists()) {
                    throw new DuplicatePatientIdentifierException;
                }

                $numberExists = Patient::withTrashed()->where('patient_number', $patientNumber)->exists();
                if (! $numberExists || $attempt === 2) {
                    throw $exception;
                }
            }
        }

        throw new LogicException('Nomor pasien tidak dapat dibuat.');
    }
}
