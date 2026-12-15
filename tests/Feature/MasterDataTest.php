<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Livewire\Admin\MasterData;
use App\Models\AuditLog;
use App\Models\Counter;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Poli;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('allows only an active administrator to open master data pages', function (): void {
    $resources = ['poli', 'loket', 'dokter', 'jadwal-dokter', 'pengaturan'];
    foreach ([Role::Registrar, Role::Nurse, Role::Manager] as $role) {
        $user = User::factory()->create(['role' => $role]);
        foreach ($resources as $resource) {
            $this->actingAs($user)
                ->get(route('admin.master-data', ['resource' => $resource]))
                ->assertForbidden();
        }
    }

    $inactiveAdmin = User::factory()->create(['role' => Role::Admin, 'is_active' => false]);
    foreach ($resources as $resource) {
        $this->actingAs($inactiveAdmin)
            ->get(route('admin.master-data', ['resource' => $resource]))
            ->assertRedirect(route('login'));
    }

    $admin = User::factory()->create(['role' => Role::Admin]);
    foreach ($resources as $resource) {
        $response = $this->actingAs($admin)->get(route('admin.master-data', ['resource' => $resource]));
        $response->assertOk();
    }
    $response->assertSee('Data Pengaturan');
});

it('supports create, update and delete for every master data type', function (): void {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));
    $poli = Poli::factory()->create();
    $doctor = Doctor::factory()->create();

    $cases = [
        'poli' => [
            Poli::class,
            ['code' => 'TST01', 'name' => 'Poli Contoh Baru', 'daily_quota' => 12, 'is_active' => true],
            ['name' => 'Poli Contoh Diperbarui'],
            'name', 'Poli Contoh Diperbarui',
        ],
        'loket' => [
            Counter::class,
            ['name' => 'Loket Contoh Baru', 'poli_id' => $poli->id, 'is_active' => true],
            ['name' => 'Loket Contoh Diperbarui'],
            'name', 'Loket Contoh Diperbarui',
        ],
        'dokter' => [
            Doctor::class,
            ['name' => 'Dokter Contoh Baru', 'is_active' => true],
            ['name' => 'Dokter Contoh Diperbarui'],
            'name', 'Dokter Contoh Diperbarui',
        ],
        'jadwal-dokter' => [
            DoctorSchedule::class,
            ['doctor_id' => $doctor->id, 'poli_id' => $poli->id, 'day_of_week' => 3, 'start_time' => '09:00', 'end_time' => '10:30', 'is_active' => true],
            ['end_time' => '11:00'],
            'end_time', '11:00',
        ],
        'pengaturan' => [
            Setting::class,
            ['key' => 'contoh_batas', 'value' => '5', 'is_active' => true],
            ['value' => '6'],
            'value', '6',
        ],
    ];

    foreach ($cases as $resource => [$modelClass, $attributes, $changes, $column, $expected]) {
        $component = Livewire::test(MasterData::class, ['resource' => $resource]);
        foreach ($attributes as $field => $value) {
            $component->set('form.'.$field, $value);
        }
        $component->call('save')->assertHasNoErrors();

        $record = $modelClass::query()->latest('id')->firstOrFail();
        $component->call('edit', $record->id);
        foreach ($changes as $field => $value) {
            $component->set('form.'.$field, $value);
        }
        $component->call('save')->assertHasNoErrors();
        $actual = (string) $record->fresh()->getAttribute($column);
        if (str_ends_with($column, '_time')) {
            $actual = substr($actual, 0, 5);
        }
        expect($actual)->toBe($expected);

        $component->call('delete', $record->id)->assertHasNoErrors();
        expect($modelClass::query()->find($record->id))->toBeNull();
    }

    expect(AuditLog::query()->where('action', 'settings.changed')->exists())->toBeTrue();
});

it('rejects invalid master data values with Indonesian validation errors', function (): void {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));

    Livewire::test(MasterData::class, ['resource' => 'jadwal-dokter'])
        ->set('form.doctor_id', 999)
        ->set('form.poli_id', 999)
        ->set('form.day_of_week', 8)
        ->set('form.start_time', '12:00')
        ->set('form.end_time', '11:00')
        ->call('save')
        ->assertHasErrors(['form.doctor_id', 'form.poli_id', 'form.day_of_week', 'form.end_time']);
});

it('seeds example accounts and master data idempotently', function (): void {
    Artisan::call('db:seed', ['--class' => DatabaseSeeder::class]);
    $first = [
        User::query()->count(), Poli::query()->count(), Counter::query()->count(), Doctor::query()->count(),
        DoctorSchedule::query()->count(), Setting::query()->count(),
    ];

    Artisan::call('db:seed', ['--class' => DatabaseSeeder::class]);
    $second = [
        User::query()->count(), Poli::query()->count(), Counter::query()->count(), Doctor::query()->count(),
        DoctorSchedule::query()->count(), Setting::query()->count(),
    ];

    expect($first)->toBe([4, 2, 2, 2, 2, 4])
        ->and($second)->toBe($first)
        ->and(User::query()->where('role', Role::Admin->value)->exists())->toBeTrue()
        ->and(DB::table('users')->where('password', 'password')->exists())->toBeFalse();
});
