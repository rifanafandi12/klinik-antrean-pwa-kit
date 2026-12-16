<?php

declare(strict_types=1);

namespace App\Livewire\Patients;

use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PatientEditPage extends Component
{
    #[Locked]
    public int $patientId;

    public function mount(int $patientId): void
    {
        Gate::authorize('manage-patients');
        $this->patientId = $patientId;
    }

    public function render(): mixed
    {
        return view('livewire.patients.patient-edit-page')->layout('layouts.app');
    }
}
