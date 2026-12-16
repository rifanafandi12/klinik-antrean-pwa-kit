<?php

declare(strict_types=1);

namespace App\Livewire\Visits;

use App\Actions\Patients\SearchPatients;
use App\Actions\Visits\RegisterVisit;
use App\Exceptions\ActiveVisitAlreadyExistsException;
use App\Exceptions\PatientSearchThrottledException;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RegisterVisitPage extends Component
{
    #[Locked]
    public int $step = 1;

    public string $searchTerm = '';

    /** @var list<array{id: int, patient_number: string, full_name: string, phone: string, nik: string}> */
    #[Locked]
    public array $patients = [];

    #[Locked]
    public ?int $patientId = null;

    public int|string|null $poliId = null;

    public int|string|null $doctorId = null;

    public string $visitDate = '';

    public bool $privacyConsent = false;

    #[Locked]
    public ?int $registeredVisitId = null;

    public string $notice = '';

    public function mount(): void
    {
        Gate::authorize('create', Visit::class);
        $this->visitDate = now()->toDateString();
    }

    public function search(SearchPatients $searchPatients): void
    {
        $this->validate([
            'searchTerm' => ['required', 'string', 'min:2', 'max:150'],
        ], [
            'searchTerm.required' => 'Masukkan kata pencarian pasien.',
            'searchTerm.min' => 'Kata pencarian minimal 2 karakter.',
            'searchTerm.max' => 'Kata pencarian terlalu panjang.',
        ]);

        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        try {
            $matches = $searchPatients($this->searchTerm, $actor);
        } catch (PatientSearchThrottledException $exception) {
            $this->addError('searchTerm', $exception->getMessage());

            return;
        }

        $this->patients = array_values($matches->map(static function (Patient $patient): array {
            return [
                'id' => $patient->id,
                'patient_number' => $patient->patient_number,
                'full_name' => $patient->full_name,
                'phone' => app(SearchPatients::class)->mask($patient->phone),
                'nik' => app(SearchPatients::class)->mask($patient->nik),
            ];
        })->all());
    }

    public function selectPatient(int $patientId): void
    {
        abort_unless(collect($this->patients)->contains('id', $patientId), 404);
        $this->patientId = $patientId;
        $this->step = 2;
        $this->resetValidation();
    }

    public function next(): void
    {
        abort_unless($this->step === 2 && $this->patientId !== null, 403);

        $this->validate([
            'poliId' => ['required', 'integer', 'exists:polis,id'],
            'doctorId' => ['nullable', 'integer', 'exists:doctors,id'],
            'visitDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'privacyConsent' => ['accepted'],
        ], [
            'poliId.required' => 'Poli wajib dipilih.',
            'poliId.exists' => 'Poli yang dipilih tidak tersedia.',
            'doctorId.exists' => 'Dokter yang dipilih tidak tersedia.',
            'visitDate.required' => 'Tanggal kunjungan wajib diisi.',
            'visitDate.after_or_equal' => 'Tanggal kunjungan tidak boleh sebelum hari ini.',
            'privacyConsent.accepted' => 'Pemberitahuan privasi harus disetujui.',
        ]);

        $this->step = 3;
    }

    public function back(): void
    {
        if ($this->step === 3) {
            $this->step = 2;

            return;
        }

        if ($this->step === 2) {
            $this->step = 1;
        }
    }

    public function confirm(RegisterVisit $registerVisit): void
    {
        abort_unless($this->step === 3 && $this->patientId !== null, 403);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        try {
            $visit = $registerVisit(
                $this->patientId,
                (int) $this->poliId,
                $this->doctorId === null || $this->doctorId === '' ? null : (int) $this->doctorId,
                $this->visitDate,
                $this->privacyConsent,
                $actor,
            );
        } catch (ActiveVisitAlreadyExistsException $exception) {
            $this->addError('visitDate', $exception->getMessage());
            $this->step = 2;

            return;
        } catch (InvalidArgumentException $exception) {
            $this->addError('doctorId', $exception->getMessage());
            $this->step = 2;

            return;
        }

        $this->registeredVisitId = $visit->id;
        $this->notice = 'Kunjungan berhasil didaftarkan. Nomor antrean diterbitkan pada tahap pengelolaan antrean.';
    }

    /** @return array<int, string> */
    public function polis(): array
    {
        return Poli::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> */
    public function doctors(): array
    {
        if ($this->poliId === null || $this->poliId === '' || $this->visitDate === '') {
            return [];
        }

        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $this->visitDate)?->dayOfWeek;
        } catch (\Throwable) {
            return [];
        }

        if ($day === null) {
            return [];
        }

        return Doctor::query()
            ->where('is_active', true)
            ->whereHas('schedules', fn ($query) => $query
                ->where('poli_id', (int) $this->poliId)
                ->where('day_of_week', $day)
                ->where('is_active', true))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /** @return array{id: int, patient_number: string, full_name: string, phone: string, nik: string}|null */
    public function selectedPatient(): ?array
    {
        return collect($this->patients)->firstWhere('id', $this->patientId);
    }

    public function selectedPoli(): string
    {
        return $this->polis()[(int) $this->poliId] ?? '-';
    }

    public function selectedDoctor(): string
    {
        return $this->doctors()[(int) $this->doctorId] ?? 'Dokter belum dipilih';
    }

    public function render(): mixed
    {
        Gate::authorize('create', Visit::class);

        return view('livewire.visits.register-visit-page')->layout('layouts.app');
    }
}
