<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

it('applies the documented role matrix and denies unlisted access', function (): void {
    $matrix = [
        'manage-master-data' => [Role::Admin],
        'manage-users' => [Role::Admin],
        'review-audit-logs' => [Role::Admin],
        'manage-patients' => [Role::Admin, Role::Registrar],
        'register-visits' => [Role::Admin, Role::Registrar],
        'delete-patients' => [Role::Admin],
        'view-queue' => [Role::Admin, Role::Registrar, Role::Nurse],
        'call-queue' => [Role::Admin, Role::Nurse],
        'cancel-queue' => [Role::Admin, Role::Registrar],
        'view-reports' => [Role::Admin, Role::Manager],
    ];

    foreach (Role::cases() as $role) {
        $user = User::factory()->create(['role' => $role]);
        foreach ($matrix as $ability => $allowedRoles) {
            expect(Gate::forUser($user)->allows($ability))->toBe(in_array($role, $allowedRoles, true));
        }
        expect(Gate::forUser($user)->allows('undeclared-sensitive-action'))->toBeFalse();
        expect(Gate::forUser($user)->allows('change-own-password', $user))->toBeTrue()
            ->and(Gate::forUser($user)->allows('change-own-password', User::factory()->create()))->toBeFalse();

        $inactive = User::factory()->create(['role' => $role, 'is_active' => false]);
        foreach (array_keys($matrix) as $ability) {
            expect(Gate::forUser($inactive)->allows($ability))->toBeFalse();
        }
        expect(Gate::forUser($inactive)->allows('change-own-password', $inactive))->toBeFalse();
    }
});

it('returns 403 to each unprivileged role across master data, user and audit areas', function (): void {
    $paths = ['/admin/poli', '/admin/loket', '/admin/dokter', '/admin/jadwal-dokter', '/admin/pengaturan', '/admin/pengguna', '/admin/audit'];

    foreach ([Role::Registrar, Role::Nurse, Role::Manager] as $role) {
        $user = User::factory()->create(['role' => $role]);
        foreach ($paths as $path) {
            $this->actingAs($user)->get($path)->assertForbidden();
        }
    }

    $inactiveAdmin = User::factory()->create(['role' => Role::Admin, 'is_active' => false]);
    foreach ($paths as $path) {
        $this->actingAs($inactiveAdmin)->get($path)->assertRedirect(route('login'));
    }
});
