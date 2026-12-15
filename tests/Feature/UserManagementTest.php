<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Livewire\Admin\Users;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('allows only administrators to view and manage user accounts', function (): void {
    foreach ([Role::Registrar, Role::Nurse, Role::Manager] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('admin.users'))
            ->assertForbidden();
    }

    $admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($admin)->get(route('admin.users'))->assertOk()->assertSee('Manajemen pengguna');
});

it('creates and updates users while auditing only safe field names', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($admin);

    $component = Livewire::test(Users::class)
        ->set('form.name', 'Petugas Contoh Baru')
        ->set('form.email', 'staf-baru@example.test')
        ->set('form.role', Role::Registrar->value)
        ->set('form.password', 'passwordcontohpanjang')
        ->set('form.password_confirmation', 'passwordcontohpanjang')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Pengguna berhasil dibuat.');

    $created = User::query()->where('email', 'staf-baru@example.test')->sole();
    expect(Hash::check('passwordcontohpanjang', $created->password))->toBeTrue();

    $component->call('edit', $created->id)
        ->set('form.role', Role::Nurse->value)
        ->set('form.is_active', false)
        ->call('save')
        ->assertHasNoErrors();

    expect($created->fresh()->role)->toBe(Role::Nurse)
        ->and($created->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('action', 'user.created')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.role_changed')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.deactivated')->exists())->toBeTrue();

    $component->call('edit', $created->id)
        ->set('form.is_active', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($created->fresh()->is_active)->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.updated')->sole()->metadata)->toBe(['fields' => ['is_active']]);

    foreach (AuditLog::query()->get() as $entry) {
        expect($entry->toJson())->not->toContain('staf-baru@example.test', 'Petugas Contoh Baru', 'passwordcontohpanjang');
    }
});

it('prevents the only active administrator from demoting or deactivating themselves', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($admin);

    Livewire::test(Users::class)
        ->call('edit', $admin->id)
        ->set('form.role', Role::Manager->value)
        ->call('save')
        ->assertHasErrors('form.role');

    Livewire::test(Users::class)
        ->call('edit', $admin->id)
        ->set('form.is_active', false)
        ->call('save')
        ->assertHasErrors('form.role');

    expect($admin->fresh()->role)->toBe(Role::Admin)
        ->and($admin->fresh()->is_active)->toBeTrue()
        ->and(User::query()->where('role', Role::Admin->value)->where('is_active', true)->count())->toBe(1);
});
