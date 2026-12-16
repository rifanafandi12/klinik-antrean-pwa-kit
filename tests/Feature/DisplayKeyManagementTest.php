<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Livewire\Admin\MasterData;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('[FR-07/NFR-01] allows only an admin to rotate the screen key and audits without recording it', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar)->get('/admin/pengaturan')->assertForbidden();

    $admin = User::factory()->create(['role' => Role::Admin]);
    $component = Livewire::actingAs($admin)->test(MasterData::class, ['resource' => 'pengaturan'])
        ->call('rotateDisplayKey')
        ->assertHasNoErrors()
        ->assertSee('Kunci berhasil diputar.');
    $key = $component->get('form.value');

    expect($key)->toMatch('/^[A-Za-z0-9]{64}$/')
        ->and(Setting::query()->where('key', 'display_access_key')->value('value'))->toBe($key)
        ->and(AuditLog::query()->where('action', 'settings.changed')->sole()->toJson())->not->toContain($key)
        ->and($this->get('/display?key='.$key))->assertOk()->and($this->get('/display?key='.str_repeat('x', 64)))->assertNotFound();
});
