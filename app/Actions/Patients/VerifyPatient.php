<?php

declare(strict_types=1);

namespace App\Actions\Patients;

use App\Models\Patient;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VerifyPatient
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(int $patientId, User $actor): Patient
    {
        $patient = Patient::query()->findOrFail($patientId);
        Gate::forUser($actor)->authorize('verify', $patient);

        return DB::transaction(function () use ($actor, $patientId): Patient {
            $locked = Patient::query()->whereKey($patientId)->lockForUpdate()->firstOrFail();
            if ($locked->verified_at === null) {
                $locked->forceFill(['verified_at' => now()])->save();
                $this->auditLogger->record('patient.verified', $actor, $locked, ['verified_at']);
            }

            return $locked;
        });
    }
}
