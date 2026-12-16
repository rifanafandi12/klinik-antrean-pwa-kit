<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Actions\Visits\RegisterOnlineVisit;
use App\Enums\Sex;
use App\Models\Poli;
use App\Services\PatientIdentifierHasher;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LogicException;

class PublicRegistration extends Component
{
    /** @var array<string, mixed> */
    public array $form = [];

    public bool $privacyNoticeAccepted = false;

    public string $website = '';

    #[Locked]
    public ?string $ticketUrl = null;

    public string $notice = '';

    public function mount(): void
    {
        $this->form = [
            'full_name' => '', 'birth_date' => '', 'sex' => '', 'phone' => '', 'nik' => '', 'poli_id' => '',
        ];
    }

    public function submit(RegisterOnlineVisit $register, PatientIdentifierHasher $hasher): void
    {
        if ($this->website !== '') {
            $this->ticketUrl = null;
            $this->notice = 'Permintaan pendaftaran diterima. Jika data valid, tautan tiket akan tersedia di halaman ini.';

            return;
        }

        $this->validate([
            'form.full_name' => ['required', 'string', 'max:150'],
            'form.birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'form.sex' => ['nullable', 'in:female,male'],
            'form.phone' => ['required', 'string', 'max:30', 'regex:/^\\+?[0-9() .-]{8,30}$/', function (string $attribute, mixed $value, \Closure $fail) use ($hasher): void {
                try {
                    $hasher->normalizePhone(is_string($value) ? $value : null);
                } catch (InvalidArgumentException) {
                    $fail('Format nomor telepon tidak valid.');
                }
            }],
            'form.nik' => ['nullable', 'digits:16'],
            'form.poli_id' => ['required', 'integer', 'exists:polis,id'],
            'privacyNoticeAccepted' => ['accepted'],
        ], [
            '*.required' => ':attribute wajib diisi.',
            '*.date_format' => 'Tanggal lahir tidak valid.',
            '*.before_or_equal' => 'Tanggal lahir tidak boleh setelah hari ini.',
            '*.digits' => 'NIK harus terdiri dari 16 digit.',
            '*.exists' => 'Poli tidak tersedia.',
            '*.accepted' => 'Persetujuan pemberitahuan privasi wajib diberikan.',
        ], [
            'form.full_name' => 'nama lengkap',
            'form.birth_date' => 'tanggal lahir',
            'form.sex' => 'jenis kelamin',
            'form.phone' => 'nomor telepon',
            'form.nik' => 'NIK',
            'form.poli_id' => 'poli tujuan',
            'privacyNoticeAccepted' => 'persetujuan privasi',
        ]);

        $ip = (string) request()->ip();
        try {
            $registration = [
                'full_name' => $this->requiredString('full_name'),
                'birth_date' => $this->requiredString('birth_date'),
                'sex' => $this->optionalString('sex'),
                'phone' => $this->requiredString('phone'),
                'nik' => $this->optionalString('nik'),
            ];
            $ticket = $register($registration, (int) $this->requiredString('poli_id'), $ip);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0] ?? 'Pendaftaran belum dapat diproses.');
            }

            return;
        }

        $this->ticketUrl = route('public.ticket', ['token' => $ticket->public_token]);
        $this->notice = 'Pendaftaran diterima. Simpan tautan tiket berikut untuk melihat perkembangan antrean.';
        $this->reset('form', 'privacyNoticeAccepted');
        $this->form = ['full_name' => '', 'birth_date' => '', 'sex' => '', 'phone' => '', 'nik' => '', 'poli_id' => ''];
    }

    /** @return array<string, string> */
    public function sexOptions(): array
    {
        return [Sex::Female->value => Sex::Female->label(), Sex::Male->value => Sex::Male->label()];
    }

    private function requiredString(string $field): string
    {
        $value = $this->form[$field] ?? null;
        if (! is_string($value) || $value === '') {
            throw new LogicException('Data pendaftaran tervalidasi tidak lengkap.');
        }

        return $value;
    }

    private function optionalString(string $field): ?string
    {
        $value = $this->form[$field] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_string($value)) {
            throw new LogicException('Data pendaftaran tervalidasi tidak valid.');
        }

        return $value;
    }

    public function render(): mixed
    {
        return view('livewire.public-registration', [
            'polis' => Poli::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'sexOptions' => $this->sexOptions(),
        ])->layout('layouts.public');
    }
}
