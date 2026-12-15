<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            $this->command?->warn('Akun contoh tidak dibuat di luar lingkungan local atau testing.');

            return;
        }

        foreach ([
            ['name' => 'Admin Contoh', 'email' => 'admin@example.test', 'role' => Role::Admin],
            ['name' => 'Petugas Contoh', 'email' => 'registrar@example.test', 'role' => Role::Registrar],
            ['name' => 'Perawat Contoh', 'email' => 'nurse@example.test', 'role' => Role::Nurse],
            ['name' => 'Manajer Contoh', 'email' => 'manager@example.test', 'role' => Role::Manager],
        ] as $account) {
            $password = bin2hex(random_bytes(24));
            $user = User::query()->firstOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'role' => $account['role'], 'password' => $password, 'is_active' => true],
            );

            if ($user->wasRecentlyCreated && app()->environment('local') && getenv('CI') === false) {
                $this->command?->line("Akun contoh {$user->email} ({$account['role']->value}) - kata sandi sekali pakai: {$password}");
            }
        }
    }
}
