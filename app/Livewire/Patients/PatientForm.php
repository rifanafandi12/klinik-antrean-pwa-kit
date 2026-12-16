<?php

declare(strict_types=1);

namespace App\Livewire\Patients;

use App\Actions\Patients\CreatePatient;
use App\Actions\Patients\UpdatePatient;
use App\Actions\Patients\ViewPatient;
use App\Enums\Sex;
use App\Exceptions\DuplicatePatientIdentifierException;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PatientForm extends Component
{
    #[Locked]
    public ?int $patientId = null;

    /** @var array<string, string|null> */
    public array $form = [];

    public bool $privacyNoticeAccepted = false;

    public bool $clearPhone = false;

    public bool $clearNik = false;

    public string $notice = '';

    public function mount(?int $patientId = null): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $this->patientId = $patientId;

        if ($patientId === null) {
            Gate::authorize('create', Patient::class);
            $this->resetForm();

            return;
        }

        $patient = app(ViewPatient::class)($patientId, $actor);
        Gate::authorize('update', $patient);
        $this->form = [
            'full_name' => $patient->full_name,
            'birth_date' => Carbon::parse($patient->birth_date)->toDateString(),
            'sex' => $patient->sex?->value,
            'phone' => '',
            'nik' => '',
        ];
    }

    public function save(CreatePatient $createPatient, UpdatePatient $updatePatient): mixed
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        $rules = [
            'form.full_name' => ['required', 'string', 'max:150'],
            'form.birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'form.sex' => ['nullable', Rule::enum(Sex::class)],
            'form.phone' => ['nullable', 'string', 'max:30', 'regex:/^(?:\+?62|0062|0|8)[0-9\s().-]*$/'],
            'form.nik' => ['nullable', 'digits:16'],
        ];

        if ($this->patientId === null) {
            $rules['privacyNoticeAccepted'] = ['accepted'];
        }

        $validated = $this->validate($rules, [
            '*.required' => ':attribute wajib diisi.',
            '*.date_format' => 'Tanggal lahir tidak valid.',
            '*.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            '*.regex' => 'Gunakan nomor telepon Indonesia yang valid.',
            '*.digits' => 'NIK harus terdiri dari 16 digit.',
            'privacyNoticeAccepted.accepted' => 'Pemberitahuan privasi harus disetujui.',
        ], [
            'form.full_name' => 'nama lengkap',
            'form.birth_date' => 'tanggal lahir',
            'form.sex' => 'jenis kelamin',
            'form.phone' => 'nomor telepon',
            'form.nik' => 'NIK',
        ]);

        $attributes = [
            'full_name' => $validated['form']['full_name'],
            'birth_date' => $validated['form']['birth_date'],
            'sex' => ($validated['form']['sex'] ?? '') === '' ? null : Sex::from($validated['form']['sex']),
            'phone' => ($validated['form']['phone'] ?? '') === '' ? null : $validated['form']['phone'],
            'nik' => ($validated['form']['nik'] ?? '') === '' ? null : $validated['form']['nik'],
        ];

        if ($this->patientId !== null) {
            if ($this->clearPhone && $attributes['phone'] === null) {
                $attributes['phone'] = null;
            } elseif ($attributes['phone'] === null) {
                unset($attributes['phone']);
            }

            if ($this->clearNik && $attributes['nik'] === null) {
                $attributes['nik'] = null;
            } elseif ($attributes['nik'] === null) {
                unset($attributes['nik']);
            }
        }

        try {
            if ($this->patientId === null) {
                $createPatient(
                    $attributes['full_name'],
                    $attributes['birth_date'],
                    $attributes['sex'],
                    $attributes['phone'],
                    $attributes['nik'],
                    true,
                    $actor,
                );
                $this->notice = 'Data pasien berhasil disimpan.';
            } else {
                $updatePatient($this->patientId, $attributes, $actor);
                $this->notice = 'Perubahan data pasien berhasil disimpan.';
            }
        } catch (DuplicatePatientIdentifierException) {
            $this->addError('form.nik', 'NIK tersebut sudah terdaftar.');

            return null;
        } catch (\InvalidArgumentException $exception) {
            $this->addError('form.phone', $exception->getMessage());

            return null;
        }

        return $this->redirect($this->patientId === null
            ? route('patients.index')
            : route('patients.show', $this->patientId));
    }

    /** @return array<Sex> */
    public function sexes(): array
    {
        return Sex::cases();
    }

    public function title(): string
    {
        return $this->patientId === null ? 'Daftarkan pasien' : 'Ubah data pasien';
    }

    private function resetForm(): void
    {
        $this->form = [
            'full_name' => '', 'birth_date' => '', 'sex' => null, 'phone' => null, 'nik' => null,
        ];
    }

    public function render(): mixed
    {
        return view('livewire.patients.patient-form');
    }
}
