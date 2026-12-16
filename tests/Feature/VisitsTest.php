<?php

declare(strict_types=1);

use App\Actions\Queue\CancelTicket;
use App\Actions\Visits\RegisterVisit;
use App\Enums\Role;
use App\Exceptions\ActiveVisitAlreadyExistsException;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

it('[FR-04/FR-09/NFR-01] registers a visit with privacy consent and audits the created visit', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $patient = Patient::factory()->create();
    $poli = Poli::factory()->create();
    $this->actingAs($registrar);

    $visit = app(RegisterVisit::class)($patient->id, $poli->id, null, now()->toDateString(), true, $registrar);

    expect($visit->source->value)->toBe('counter')
        ->and($visit->active_key)->toBe(Visit::activeKeyFor($patient->id, $poli->id, now()->toDateString()))
        ->and($visit->ticket()->exists())->toBeTrue()
        ->and($patient->fresh()->consent_at)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'visit.created')->sole()->auditable_id)->toBe($visit->id);
});

it('[BR-02] prevents a second active visit for the same patient, poli and date, then permits registration after cancellation', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $patient = Patient::factory()->create();
    $poli = Poli::factory()->create();
    $this->actingAs($registrar);
    $register = app(RegisterVisit::class);
    $date = now()->addDay()->toDateString();

    $first = $register($patient->id, $poli->id, null, $date, true, $registrar);

    expect(fn () => $register($patient->id, $poli->id, null, $date, true, $registrar))
        ->toThrow(ActiveVisitAlreadyExistsException::class);

    app(CancelTicket::class)($first->ticket()->firstOrFail(), $registrar);
    $second = $register($patient->id, $poli->id, null, $date, true, $registrar);

    expect($second->id)->not->toBe($first->id)
        ->and(Visit::query()->where('patient_id', $patient->id)->whereNull('cancelled_at')->count())->toBe(1);
});

it('[FR-04] validates a selected doctor against the active schedule for the selected poli and date', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $patient = Patient::factory()->create();
    $poli = Poli::factory()->create();
    $doctor = Doctor::factory()->create();
    $date = now()->addDay();
    $this->actingAs($registrar);

    DoctorSchedule::factory()->create([
        'doctor_id' => $doctor->id,
        'poli_id' => $poli->id,
        'day_of_week' => $date->dayOfWeek,
        'is_active' => true,
    ]);

    $visit = app(RegisterVisit::class)(
        $patient->id,
        $poli->id,
        $doctor->id,
        $date->toDateString(),
        true,
        $registrar,
    );

    expect($visit->doctor_id)->toBe($doctor->id);
});

it('[NFR-01] denies nurse and manager access to patient and individual visit areas', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $patient = Patient::factory()->create();
    $this->actingAs($admin);
    $this->get(route('patients.show', $patient->id))->assertOk();
    $paths = [
        '/pasien', '/pasien/baru', '/pasien/1', '/pasien/1/ubah', '/kunjungan/baru',
    ];

    foreach ([Role::Nurse, Role::Manager] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get('/pasien/999999')->assertForbidden();

        foreach ($paths as $path) {
            $this->actingAs($user)->get($path)->assertForbidden();
        }

        expect(Gate::forUser($user)->allows('manage-patients'))->toBeFalse()
            ->and(Gate::forUser($user)->allows('register-visits'))->toBeFalse();
    }
});

it('[FR-09/NFR-01] does not include patient values in visit audit metadata', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $patient = Patient::factory()->create([
        'full_name' => 'Nama Pribadi Contoh',
        'phone' => '+6281234567890',
        'nik' => '1234567890123456',
    ]);
    $poli = Poli::factory()->create();
    $this->actingAs($registrar);

    app(RegisterVisit::class)($patient->id, $poli->id, null, now()->toDateString(), true, $registrar);

    $entries = AuditLog::query()->get();
    foreach ($entries as $entry) {
        expect($entry->toJson())->not->toContain('Nama Pribadi Contoh', '1234567890123456', '+6281234567890');
    }
});
