<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Registrar = 'registrar';
    case Nurse = 'nurse';
    case Manager = 'manager';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Registrar => 'Petugas pendaftaran',
            self::Nurse => 'Perawat',
            self::Manager => 'Manajer',
        };
    }
}
