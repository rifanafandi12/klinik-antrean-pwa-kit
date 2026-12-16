<?php

declare(strict_types=1);

namespace App\Livewire\Patients;

use Livewire\Attributes\Locked;
use Livewire\Component;

class PatientFormPage extends Component
{
    #[Locked]
    public ?int $patientId = null;

    public function mount(?int $patientId = null): void
    {
        $this->patientId = $patientId;
    }

    public function render(): mixed
    {
        return view('livewire.patients.patient-form-page')->layout('layouts.app', ['patientId' => $this->patientId]);
    }
}
