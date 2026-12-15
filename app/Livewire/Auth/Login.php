<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Actions\Auth\AuthenticateUser;
use App\Enums\AuthenticationResult;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public function login(AuthenticateUser $authenticateUser): mixed
    {
        $validated = $this->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat surel wajib diisi.',
            'email.email' => 'Masukkan alamat surel yang valid.',
            'email.max' => 'Alamat surel terlalu panjang.',
            'password.required' => 'Kata sandi wajib diisi.',
        ], [
            'email' => 'alamat surel',
            'password' => 'kata sandi',
        ]);

        $result = $authenticateUser($validated['email'], $validated['password'], request());

        if ($result === AuthenticationResult::Throttled) {
            $this->password = '';
            $this->addError('email', 'Terlalu banyak percobaan masuk. Silakan coba lagi sebentar.');

            return null;
        }

        if ($result === AuthenticationResult::Failed) {
            $this->password = '';
            $this->addError('email', 'Alamat surel atau kata sandi tidak cocok.');

            return null;
        }

        return $this->redirectIntended(route('home'));
    }

    public function render(): mixed
    {
        return view('livewire.auth.login')->layout('layouts.app');
    }
}
