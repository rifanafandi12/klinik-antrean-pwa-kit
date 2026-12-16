<?php

declare(strict_types=1);

use App\Actions\Patients\CreatePatient;
use App\Actions\Patients\MergePatients;
use App\Actions\Patients\VerifyPatient;
use App\Actions\Visits\RegisterVisit;
use App\Enums\Role;
use App\Enums\Sex;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('[FR-10/NFR-01] lets a registrar verify an online patient and merge duplicate visits by explicit patient number', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar);
    $create = app(CreatePatient::class);
    $target = $create('Pasien Contoh Utama', '1988-01-01', Sex::Female, null, null, true, $registrar);
    $duplicate = $create('Pasien Contoh Duplikat', '1988-01-01', Sex::Female, '081234567890', '1234567890123456', true, $registrar);
    $poli = Poli::factory()->create();
    $visit = app(RegisterVisit::class)($duplicate->id, $poli->id, null, now('Asia/Jakarta')->addDay()->toDateString(), true, $registrar);

    app(VerifyPatient::class)($duplicate->id, $registrar);
    $merged = app(MergePatients::class)($duplicate->id, $target->patient_number, $registrar);

    expect($merged->id)->toBe($target->id)
        ->and($merged->phone)->toBe('+6281234567890')
        ->and($merged->nik)->toBe('1234567890123456')
        ->and($merged->verified_at)->not->toBeNull()
        ->and(Patient::query()->find($duplicate->id))->toBeNull()
        ->and(Patient::withTrashed()->findOrFail($duplicate->id)->phone)->toBeNull()
        ->and($visit->fresh()->patient_id)->toBe($target->id)
        ->and($visit->fresh()->active_key)->toBe(Visit::activeKeyFor($target->id, $poli->id, $visit->visit_date->toDateString()))
        ->and(AuditLog::query()->where('action', 'patient.verified')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'patient.merged')->count())->toBe(1);

    foreach (AuditLog::query()->get() as $entry) {
        expect($entry->toJson())->not->toContain('1234567890123456', '+6281234567890', 'Pasien Contoh Duplikat');
    }
});

it('[NFR-01] prevents merging patients with the same active visit and denies managers', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $manager = User::factory()->create(['role' => Role::Manager]);
    $this->actingAs($registrar);
    $create = app(CreatePatient::class);
    $target = $create('Pasien Contoh Target', '1990-01-01', null, null, null, true, $registrar);
    $source = $create('Pasien Contoh Sumber', '1990-01-01', null, null, null, true, $registrar);
    $poli = Poli::factory()->create();
    $date = now('Asia/Jakarta')->addDay()->toDateString();
    $register = app(RegisterVisit::class);
    $register($target->id, $poli->id, null, $date, true, $registrar);
    $sourceVisit = $register($source->id, $poli->id, null, $date, true, $registrar);

    expect(fn () => app(MergePatients::class)($source->id, $target->patient_number, $registrar))
        ->toThrow(ValidationException::class);
    expect($sourceVisit->fresh()->patient_id)->toBe($source->id)
        ->and(Patient::query()->find($source->id))->not->toBeNull();

    $this->actingAs($manager);
    expect(fn () => app(MergePatients::class)($source->id, $target->patient_number, $manager))
        ->toThrow(AuthorizationException::class);
});
