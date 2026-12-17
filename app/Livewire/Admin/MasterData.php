<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Actions\Display\CreateDisplayPairing;
use App\Actions\Display\RevokeDisplayPairings;
use App\Actions\MasterData\DeleteMasterDataRecord;
use App\Actions\MasterData\SaveMasterDataRecord;
use App\Models\Counter;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Poli;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\Response;

class MasterData extends Component
{
    use WithPagination;

    /** @var array<string, mixed> */
    public array $form = [];

    #[Locked]
    public string $resource;

    #[Locked]
    public ?int $recordId = null;

    public string $notice = '';

    #[Locked]
    public string $displayPairingUrl = '';

    /** @var array<string, array<string, mixed>> */
    private const RESOURCES = [
        'poli' => [
            'title' => 'Poli', 'model' => Poli::class, 'table' => 'polis',
            'fields' => [
                'code' => ['label' => 'Kode poli', 'type' => 'text'],
                'name' => ['label' => 'Nama poli', 'type' => 'text'],
                'daily_quota' => ['label' => 'Kuota harian', 'type' => 'number', 'nullable' => true],
                'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
            ],
            'columns' => ['code' => 'Kode', 'name' => 'Nama poli', 'daily_quota' => 'Kuota', 'is_active' => 'Status'],
        ],
        'loket' => [
            'title' => 'Loket', 'model' => Counter::class, 'table' => 'counters',
            'fields' => [
                'name' => ['label' => 'Nama loket', 'type' => 'text'],
                'poli_id' => ['label' => 'Poli', 'type' => 'select', 'options' => 'polis', 'nullable' => true],
                'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
            ],
            'columns' => ['name' => 'Nama loket', 'poli.name' => 'Poli', 'is_active' => 'Status'],
        ],
        'dokter' => [
            'title' => 'Dokter', 'model' => Doctor::class, 'table' => 'doctors',
            'fields' => [
                'name' => ['label' => 'Nama dokter', 'type' => 'text'],
                'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
            ],
            'columns' => ['name' => 'Nama dokter', 'is_active' => 'Status'],
        ],
        'jadwal-dokter' => [
            'title' => 'Jadwal dokter', 'model' => DoctorSchedule::class, 'table' => 'doctor_schedules',
            'fields' => [
                'doctor_id' => ['label' => 'Dokter', 'type' => 'select', 'options' => 'doctors'],
                'poli_id' => ['label' => 'Poli', 'type' => 'select', 'options' => 'polis'],
                'day_of_week' => ['label' => 'Hari', 'type' => 'select', 'options' => 'days'],
                'start_time' => ['label' => 'Jam mulai', 'type' => 'time'],
                'end_time' => ['label' => 'Jam selesai', 'type' => 'time'],
                'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
            ],
            'columns' => ['doctor.name' => 'Dokter', 'poli.name' => 'Poli', 'day_of_week' => 'Hari', 'start_time' => 'Mulai', 'end_time' => 'Selesai', 'is_active' => 'Status'],
        ],
        'pengaturan' => [
            'title' => 'Pengaturan', 'model' => Setting::class, 'table' => 'settings',
            'fields' => [
                'key' => ['label' => 'Nama pengaturan', 'type' => 'text'],
                'value' => ['label' => 'Nilai', 'type' => 'text'],
                'is_active' => ['label' => 'Aktif', 'type' => 'checkbox'],
            ],
            'columns' => ['key' => 'Nama pengaturan', 'value' => 'Nilai', 'is_active' => 'Status'],
        ],
    ];

    public function mount(string $resource): void
    {
        abort_unless(isset(self::RESOURCES[$resource]), Response::HTTP_NOT_FOUND);
        $this->resource = $resource;
        Gate::authorize('viewAny', $this->newModel());
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $record = $this->newModel()->newQuery()->findOrFail($id);
        abort_if($record instanceof Setting && $record->key === 'display_access_key', Response::HTTP_NOT_FOUND);
        Gate::authorize('view', $record);
        $this->recordId = $record->getKey();
        $this->form = [];
        foreach ($this->fieldNames() as $field) {
            $value = $record->getAttribute($field);
            $this->form[$field] = ($this->definition()['fields'][$field]['type'] ?? null) === 'time'
                && is_string($value)
                ? substr($value, 0, 5)
                : $value;
        }
        $this->notice = 'Data siap diperbarui.';
    }

    public function save(SaveMasterDataRecord $save): void
    {
        $this->notice = '';
        $this->validate($this->rules(), $this->messages(), $this->validationAttributes());

        $record = $this->recordId === null
            ? $this->newModel()
            : $this->newModel()->newQuery()->findOrFail($this->recordId);
        Gate::authorize($this->recordId === null ? 'create' : 'update', $record);

        $attributes = $this->form;
        if (isset($this->definition()['fields']['is_active'])) {
            $attributes['is_active'] = (bool) ($attributes['is_active'] ?? false);
        }
        if (($this->definition()['fields']['daily_quota']['nullable'] ?? false) && ($attributes['daily_quota'] ?? '') === '') {
            $attributes['daily_quota'] = null;
        }
        foreach (['doctor_id', 'poli_id'] as $foreignKey) {
            if (($attributes[$foreignKey] ?? '') === '') {
                $attributes[$foreignKey] = null;
            }
        }

        try {
            $save($record, $attributes);
        } catch (QueryException) {
            $this->addError('form', 'Data belum dapat disimpan. Periksa pilihan yang masih digunakan dan coba lagi.');

            return;
        }

        $this->notice = 'Data berhasil disimpan.';
        $this->resetForm();
    }

    public function delete(int $id, DeleteMasterDataRecord $delete): void
    {
        $record = $this->newModel()->newQuery()->findOrFail($id);
        abort_if($record instanceof Setting && $record->key === 'display_access_key', Response::HTTP_NOT_FOUND);
        Gate::authorize('delete', $record);

        try {
            $delete($record);
        } catch (QueryException) {
            $this->addError('form', 'Data tidak dapat dihapus karena masih dipakai oleh data lain.');

            return;
        }

        if ($this->recordId === $id) {
            $this->resetForm();
        }
        $this->notice = 'Data berhasil dihapus.';
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->resetValidation();
    }

    public function createDisplayPairing(CreateDisplayPairing $create): void
    {
        Gate::authorize('manage-master-data');
        abort_unless($this->resource === 'pengaturan', Response::HTTP_FORBIDDEN);
        $actor = Auth::user();
        abort_unless($actor instanceof User, Response::HTTP_FORBIDDEN);

        $pairing = $create($actor);
        $this->displayPairingUrl = $pairing['url'];
        $this->notice = 'Tautan pairing berlaku sampai pukul '.$pairing['expires_at'].' WIB dan hanya dapat digunakan sekali.';
    }

    public function revokeDisplayPairings(RevokeDisplayPairings $revoke): void
    {
        Gate::authorize('manage-master-data');
        abort_unless($this->resource === 'pengaturan', Response::HTTP_FORBIDDEN);
        $actor = Auth::user();
        abort_unless($actor instanceof User, Response::HTTP_FORBIDDEN);

        $count = $revoke($actor);
        $this->displayPairingUrl = '';
        $this->notice = $count > 0
            ? 'Seluruh pairing layar telah dicabut.'
            : 'Tidak ada pairing layar aktif.';
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        $rules = [];
        foreach ($this->definition()['fields'] as $field => $configuration) {
            $rules['form.'.$field] = match ($field) {
                'code' => ['required', 'string', 'max:10', Rule::unique('polis', 'code')->ignore($this->recordId)],
                'name' => [
                    'required', 'string', 'max:'.match ($this->resource) {
                        'poli' => 100,
                        'loket' => 60,
                        default => 120,
                    },
                    ...($this->resource === 'dokter' ? [Rule::unique('doctors', 'name')->ignore($this->recordId)] : []),
                ],
                'daily_quota' => ['nullable', 'integer', 'min:1'],
                'poli_id' => [($configuration['nullable'] ?? false) ? 'nullable' : 'required', 'integer', 'exists:polis,id'],
                'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
                'day_of_week' => ['required', 'integer', 'between:0,6'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i', 'after:form.start_time'],
                'key' => ['required', 'string', 'max:100', 'not_in:display_access_key', Rule::unique('settings', 'key')->ignore($this->recordId)],
                'value' => match ($this->resource === 'pengaturan' ? ($this->form['key'] ?? null) : null) {
                    'max_recall' => ['required', 'integer', 'between:1,255'],
                    default => ['required', 'string', 'max:5000'],
                },
                'is_active' => ['boolean'],
                default => ['required', 'string'],
            };
        }

        return $rules;
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            '*.required' => ':attribute wajib diisi.',
            '*.string' => ':attribute harus berupa teks.',
            '*.max' => ':attribute terlalu panjang.',
            '*.integer' => ':attribute harus berupa angka bulat.',
            '*.exists' => 'Pilihan :attribute tidak tersedia.',
            '*.unique' => ':attribute sudah digunakan.',
            '*.not_in' => ':attribute menggunakan nama pengaturan yang dicadangkan.',
            '*.between' => 'Pilihan :attribute tidak valid.',
            '*.date_format' => 'Format :attribute harus berupa jam dan menit.',
            '*.after' => 'Jam selesai harus setelah jam mulai.',
            '*.min' => ':attribute minimal bernilai 1.',
        ];
    }

    /** @return array<string, string> */
    private function validationAttributes(): array
    {
        $attributes = [];
        foreach ($this->fieldNames() as $field) {
            $attributes['form.'.$field] = $this->fieldLabel($field);
        }

        return $attributes;
    }

    public function fieldLabel(string $field): string
    {
        return self::RESOURCES[$this->resource]['fields'][$field]['label'] ?? $field;
    }

    /** @return array<int|string, string> */
    public function optionsFor(string $field): array
    {
        return match (self::RESOURCES[$this->resource]['fields'][$field]['options'] ?? null) {
            'polis' => Poli::query()->orderBy('name')->pluck('name', 'id')->all(),
            'doctors' => Doctor::query()->orderBy('name')->pluck('name', 'id')->all(),
            'days' => [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'],
            default => [],
        };
    }

    public function dayLabel(mixed $value): string
    {
        return $this->optionsFor('day_of_week')[(int) $value] ?? '-';
    }

    /** @return LengthAwarePaginator<int, Model> */
    private function records(): LengthAwarePaginator
    {
        $query = $this->newModel()->newQuery();
        if ($this->resource === 'pengaturan') {
            $query->where('key', '!=', 'display_access_key');
        } elseif ($this->resource === 'loket') {
            $query->with('poli');
        } elseif ($this->resource === 'jadwal-dokter') {
            $query->with(['poli', 'doctor']);
        }

        return $query->orderByDesc('id')->paginate(20);
    }

    /** @return array<string, mixed> */
    private function definition(): array
    {
        return self::RESOURCES[$this->resource];
    }

    private function newModel(): Model
    {
        $model = self::RESOURCES[$this->resource]['model'];

        return new $model;
    }

    /** @return list<string> */
    private function fieldNames(): array
    {
        $names = [];
        foreach (array_keys($this->definition()['fields']) as $field) {
            if (is_string($field)) {
                $names[] = $field;
            }
        }

        return $names;
    }

    private function resetForm(): void
    {
        $this->recordId = null;
        $this->form = [];
        foreach ($this->fieldNames() as $field) {
            $this->form[$field] = match ($field) {
                'is_active' => true,
                default => '',
            };
        }
    }

    public function render(): mixed
    {
        Gate::authorize('viewAny', $this->newModel());

        return view('livewire.admin.master-data', [
            'title' => $this->definition()['title'],
            'fields' => $this->definition()['fields'],
            'columns' => $this->definition()['columns'],
            'records' => $this->records(),
        ])->layout('layouts.app');
    }
}
