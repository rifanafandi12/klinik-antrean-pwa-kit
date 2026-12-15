<?php

declare(strict_types=1);

use App\Enums\Role;

it('defines the supported roles and Indonesian labels', function (): void {
    expect(array_column(Role::cases(), 'value'))->toBe(['admin', 'registrar', 'nurse', 'manager'])
        ->and(Role::Admin->label())->toBe('Administrator')
        ->and(Role::Registrar->label())->toBe('Petugas pendaftaran')
        ->and(Role::Nurse->label())->toBe('Perawat')
        ->and(Role::Manager->label())->toBe('Manajer');
});
