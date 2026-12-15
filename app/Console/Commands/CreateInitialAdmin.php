<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Users\CreateUser;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Console\Command\Command as CommandStatus;

class CreateInitialAdmin extends Command
{
    protected $signature = 'app:create-initial-admin';

    protected $description = 'Buat akun admin pertama secara interaktif pada produksi';

    public function handle(CreateUser $createUser): int
    {
        if (config('app.env') !== 'production') {
            $this->error('Perintah ini hanya dapat dijalankan saat APP_ENV=production.');

            return CommandStatus::FAILURE;
        }

        $name = trim((string) $this->ask('Nama admin'));
        $email = mb_strtolower(trim((string) $this->ask('Alamat surel admin')));
        $password = $this->secret('Kata sandi admin (minimal 12 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi admin');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ], [
            'password.min' => 'Kata sandi minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return CommandStatus::FAILURE;
        }

        $created = DB::transaction(function () use ($createUser, $name, $email, $password): bool {
            if (User::query()->where('role', Role::Admin->value)->lockForUpdate()->exists()) {
                return false;
            }

            $createUser($name, $email, Role::Admin, (string) $password, null);

            return true;
        });

        if (! $created) {
            $this->error('Akun admin sudah tersedia. Gunakan proses pemulihan akun yang disetujui.');

            return CommandStatus::FAILURE;
        }

        $this->info('Admin pertama berhasil dibuat. Kata sandi tidak ditampilkan.');

        return CommandStatus::SUCCESS;
    }
}
