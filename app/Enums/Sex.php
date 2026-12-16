<?php

declare(strict_types=1);

namespace App\Enums;

enum Sex: string
{
    case Female = 'female';
    case Male = 'male';

    public function label(): string
    {
        return match ($this) {
            self::Female => 'Perempuan',
            self::Male => 'Laki-laki',
        };
    }
}
