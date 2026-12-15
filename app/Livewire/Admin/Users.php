<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Actions\Users\CreateUser;
use App\Actions\Users\UpdateUser;
use App\Enums\Role;
use App\Exceptions\LastActiveAdminException;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Users extends Component
{
    use WithPagination;

    /** @var array<string, mixed> */
    public array $form = [];

    #[Locked]
    public ?int $editingId = null;

    public string $notice = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $user = User::query()->findOrFail($id);
        Gate::authorize('view', $user);
        $this->editingId = $user->id;
        $this->form = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'is_active' => $user->is_active,
        ];
        $this->notice = 'Data pengguna siap diperbarui.';
    }

    public function save(CreateUser $createUser, UpdateUser $updateUser): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $this->notice = '';

        if ($this->editingId === null) {
            Gate::authorize('create', User::class);
            $validated = $this->validate($this->createRules(), $this->messages(), $this->attributes());

            try {
                $createUser(
                    $validated['form']['name'],
                    mb_strtolower(trim($validated['form']['email'])),
                    Role::from($validated['form']['role']),
                    $validated['form']['password'],
                    $actor,
                );
            } catch (QueryException) {
                $this->addError('form.email', 'Alamat surel tersebut sudah digunakan.');

                return;
            }

            $this->notice = 'Pengguna berhasil dibuat.';
            $this->resetForm();

            return;
        }

        $target = User::query()->findOrFail($this->editingId);
        Gate::authorize('update', $target);
        $validated = $this->validate($this->updateRules(), $this->messages(), $this->attributes());

        try {
            $updateUser($target, $actor, [
                'name' => $validated['form']['name'],
                'email' => mb_strtolower(trim($validated['form']['email'])),
                'role' => Role::from($validated['form']['role']),
                'is_active' => (bool) $validated['form']['is_active'],
            ]);
        } catch (LastActiveAdminException) {
            $this->addError('form.role', 'Admin aktif terakhir tidak dapat menonaktifkan atau mengubah perannya sendiri.');

            return;
        } catch (QueryException) {
            $this->addError('form.email', 'Perubahan belum dapat disimpan. Periksa alamat surel dan coba lagi.');

            return;
        }

        $this->notice = 'Data pengguna berhasil diperbarui.';
        $this->resetForm();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->resetValidation();
    }

    /** @return array<string, mixed> */
    private function createRules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:120'],
            'form.email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'form.role' => ['required', Rule::enum(Role::class)],
            'form.password' => ['required', 'confirmed', Password::min(12)],
            'form.is_active' => ['boolean'],
        ];
    }

    /** @return array<string, mixed> */
    private function updateRules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:120'],
            'form.email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->editingId)],
            'form.role' => ['required', Rule::enum(Role::class)],
            'form.is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            '*.required' => ':attribute wajib diisi.',
            '*.email' => 'Masukkan alamat surel yang valid.',
            '*.unique' => 'Alamat surel tersebut sudah digunakan.',
            '*.max' => ':attribute terlalu panjang.',
            '*.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            '*.min' => 'Kata sandi harus memiliki sedikitnya 12 karakter.',
            '*.Illuminate\\Validation\\Rules\\Password' => 'Kata sandi harus memiliki sedikitnya 12 karakter.',
        ];
    }

    /** @return array<string, string> */
    private function attributes(): array
    {
        return [
            'form.name' => 'nama',
            'form.email' => 'alamat surel',
            'form.role' => 'peran',
            'form.password' => 'kata sandi',
            'form.is_active' => 'status akun',
        ];
    }

    /** @return array<Role> */
    public function roles(): array
    {
        return Role::cases();
    }

    /** @return LengthAwarePaginator<int, User> */
    private function records(): LengthAwarePaginator
    {
        return User::query()->orderBy('name')->paginate(20);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'name' => '', 'email' => '', 'role' => Role::Registrar->value,
            'password' => '', 'password_confirmation' => '', 'is_active' => true,
        ];
    }

    public function render(): mixed
    {
        Gate::authorize('viewAny', User::class);

        return view('livewire.admin.users', ['records' => $this->records()])->layout('layouts.app');
    }
}
