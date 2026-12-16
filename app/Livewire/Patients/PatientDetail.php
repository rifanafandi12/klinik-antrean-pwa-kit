<?php

declare(strict_types=1);

namespace App\Livewire\Patients;

use App\Actions\Patients\DeletePatient;
use App\Actions\Patients\ViewPatient;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PatientDetail extends Component
{
    #[Locked]
    public Patient $patient;

    public function mount(int $patientId, ViewPatient $viewPatient): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        $this->patient = $viewPatient($patientId, $actor);
    }

    public function delete(DeletePatient $deletePatient): mixed
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        $deletePatient($this->patient->id, $actor);

        return $this->redirect(route('patients.index'));
    }

    public function canUpdate(): bool
    {
        $actor = auth()->user();

        return $actor instanceof User && Gate::forUser($actor)->allows('update', $this->patient);
    }

    public function canDelete(): bool
    {
        $actor = auth()->user();

        return $actor instanceof User && Gate::forUser($actor)->allows('delete', $this->patient);
    }

    public function render(): mixed
    {
        Gate::authorize('view', $this->patient);

        return view('livewire.patients.patient-detail')->layout('layouts.app');
    }
}
