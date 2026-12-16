<?php

declare(strict_types=1);

namespace App\Livewire\Patients;

use App\Actions\Patients\DeletePatient;
use App\Actions\Patients\SearchPatients as SearchPatientsAction;
use App\Exceptions\PatientSearchThrottledException;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PatientSearch extends Component
{
    public string $term = '';

    /** @var list<array{id: int, patient_number: string, full_name: string, phone: string, nik: string, can_delete: bool}> */
    #[Locked]
    public array $results = [];

    public string $notice = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Patient::class);
    }

    public function search(SearchPatientsAction $searchPatients): void
    {
        $this->validate([
            'term' => ['required', 'string', 'min:2', 'max:150'],
        ], [
            'term.required' => 'Masukkan nama, nomor pasien, NIK, atau nomor telepon.',
            'term.min' => 'Kata pencarian minimal 2 karakter.',
            'term.max' => 'Kata pencarian terlalu panjang.',
        ], ['term' => 'kata pencarian']);

        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        try {
            $patients = $searchPatients($this->term, $actor);
        } catch (PatientSearchThrottledException $exception) {
            $this->addError('term', $exception->getMessage());

            return;
        }

        $this->results = array_values($patients->map(fn (Patient $patient): array => [
            'id' => $patient->id,
            'patient_number' => $patient->patient_number,
            'full_name' => $patient->full_name,
            'phone' => $searchPatients->mask($patient->phone),
            'nik' => $searchPatients->mask($patient->nik),
            'can_delete' => Gate::forUser($actor)->allows('delete', $patient),
        ])->all());
    }

    public function deletePatient(int $patientId, DeletePatient $deletePatient): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        abort_unless(collect($this->results)->contains('id', $patientId), 404);

        $deletePatient($patientId, $actor);
        $this->results = array_values(array_filter(
            $this->results,
            static fn (array $result): bool => $result['id'] !== $patientId,
        ));
        $this->notice = 'Data pasien berhasil dihapus secara lunak.';
    }

    public function render(): mixed
    {
        Gate::authorize('viewAny', Patient::class);

        return view('livewire.patients.patient-search')->layout('layouts.app');
    }
}
