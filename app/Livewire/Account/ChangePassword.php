<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Actions\Users\ChangeOwnPassword as ChangeOwnPasswordAction;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class ChangePassword extends Component
{
    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $notice = '';

    public function save(ChangeOwnPasswordAction $changePassword): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        Gate::authorize('change-own-password', $user);

        $validated = $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ], [
            'currentPassword.required' => 'Kata sandi saat ini wajib diisi.',
            'currentPassword.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 12 karakter.',
        ], [
            'currentPassword' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ]);

        $changePassword($user, $validated['password']);
        $this->reset(['currentPassword', 'password', 'password_confirmation']);
        $this->notice = 'Kata sandi berhasil diperbarui.';
    }

    public function render(): mixed
    {
        return view('livewire.account.change-password')->layout('layouts.app');
    }
}
