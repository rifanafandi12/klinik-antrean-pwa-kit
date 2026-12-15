<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Livewire\Admin\AuditLogIndex;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;

uses(RefreshDatabase::class);

it('allows only administrators to review audit logs', function (): void {
    foreach ([Role::Registrar, Role::Nurse, Role::Manager] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('admin.audit'))
            ->assertForbidden();
    }

    $admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($admin)->get(route('admin.audit'))->assertOk()->assertSee('Riwayat aktivitas');
});

it('filters paginated audit entries without exposing personal values in metadata', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin, 'email' => 'rahasia@example.test']);
    $this->actingAs($admin);
    $logger = app(AuditLogger::class);

    $logger->record('auth.login', $admin, $admin);
    $logger->record('user.updated', $admin, $admin, ['email', 'password']);
    $logger->record('settings.changed', $admin, null, ['value']);

    $entry = AuditLog::query()->where('action', 'user.updated')->sole();
    expect($entry->metadata)->toBe(['fields' => ['email']])
        ->and($entry->toJson())->not->toContain('rahasia@example.test');

    Livewire::test(AuditLogIndex::class)
        ->set('userId', (string) $admin->id)
        ->set('actionFilter', 'user.updated')
        ->set('dateFrom', now()->format('Y-m-d'))
        ->set('dateTo', now()->format('Y-m-d'))
        ->call('applyFilters')
        ->assertSee('Pengguna diperbarui')
        ->assertDontSee('rahasia@example.test');

    expect(AuditLog::query()->where('action', 'settings.changed')->count())->toBe(1);
});

it('rejects updates and deletes of audit entries through Eloquent models', function (): void {
    $entry = app(AuditLogger::class)->record('auth.failed');

    expect(fn () => $entry->update(['action' => 'changed']))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class)
        ->and($entry->fresh()->action)->toBe('auth.failed');
});
