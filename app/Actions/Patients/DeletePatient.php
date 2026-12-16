<?php

declare(strict_types=1);

namespace App\Actions\Patients;

use App\Models\Patient;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeletePatient
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(int $patientId, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete-patients');

        DB::transaction(function () use ($actor, $patientId): void {
            $patient = Patient::query()->whereKey($patientId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('delete', $patient);
            $patient->delete();
            $this->auditLogger->record('patient.deleted', $actor, $patient);
        });
    }
}
