<?php

declare(strict_types=1);

namespace App\Actions\Patients;

use App\Models\Patient;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;

class ViewPatient
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(int $patientId, User $actor): Patient
    {
        Gate::forUser($actor)->authorize('viewAny', Patient::class);
        $patient = Patient::query()->findOrFail($patientId);
        Gate::forUser($actor)->authorize('view', $patient);
        $this->auditLogger->record('patient.viewed', $actor, $patient);

        return $patient;
    }
}
