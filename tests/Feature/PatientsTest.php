<?php

declare(strict_types=1);

use App\Actions\Patients\CreatePatient;
use App\Actions\Patients\DeletePatient;
use App\Actions\Patients\SearchPatients;
use App\Actions\Patients\UpdatePatient;
use App\Enums\Role;
use App\Enums\Sex;
use App\Exceptions\DuplicatePatientIdentifierException;
use App\Exceptions\PatientSearchThrottledException;
use App\Livewire\Patients\PatientForm;
use App\Livewire\Patients\PatientSearch;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use App\Services\PatientIdentifierHasher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function createExamplePatient(User $actor, string $name = 'Pasien Contoh Privasi'): Patient
{
    return app(CreatePatient::class)(
        $name,
        '1985-04-03',
        Sex::Female,
        '0812-3456-7890',
        '1234567890123456',
        true,
        $actor,
    );
}

it('[FR-03/NFR-01] encrypts phone and NIK at rest and stores only dedicated HMAC indexes', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($admin);

    $patient = createExamplePatient($admin);
    $row = DB::table('patients')->where('id', $patient->id)->first();
    $hasher = app(PatientIdentifierHasher::class);

    expect($row->phone)->not->toBe('+6281234567890')
        ->and($row->nik)->not->toBe('1234567890123456')
        ->and($row->phone_hash)->toBe($hasher->phoneHash('0812 3456 7890'))
        ->and($row->nik_hash)->toBe($hasher->nikHash('1234567890123456'))
        ->and($patient->phone)->toBe('+6281234567890')
        ->and($patient->nik)->toBe('1234567890123456')
        ->and($patient->consent_at)->not->toBeNull()
        ->and($patient->patient_number)->toMatch('/^P-[A-Z0-9]{18}$/');
});

it('[FR-03/NFR-01] searches NIK and phone by hash and returns masked result data only', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar);
    $patient = createExamplePatient($registrar);
    $search = app(SearchPatients::class);

    $byNik = $search('1234567890123456', $registrar);
    $byPhone = $search('0812 3456 7890', $registrar);

    expect($byNik->pluck('id')->all())->toBe([$patient->id])
        ->and($byPhone->pluck('id')->all())->toBe([$patient->id]);

    $component = Livewire::test(PatientSearch::class)
        ->set('term', '1234567890123456')
        ->call('search');
    $results = $component->get('results');

    expect($results)->toHaveCount(1)
        ->and($results[0]['phone'])->toEndWith('890')
        ->and($results[0]['nik'])->toEndWith('456')
        ->and($results[0]['phone'])->not->toBe('+6281234567890')
        ->and($results[0]['nik'])->not->toBe('1234567890123456')
        ->and($component->html())->toContain('********890', '********456')
        ->and(AuditLog::query()->where('action', 'patient.searched')->count())->toBe(3);
});

it('[FR-09/NFR-01] records exactly one patient viewed event when detail is opened', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar);
    $patient = createExamplePatient($registrar);

    $this->get(route('patients.show', $patient->id))
        ->assertOk()
        ->assertSee('Detail pasien')
        ->assertSee('+6281234567890')
        ->assertSee('1234567890123456');

    expect(AuditLog::query()->where('action', 'patient.viewed')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'patient.viewed')->sole()->auditable_id)->toBe($patient->id);
});

it('[FR-03/FR-09/NFR-01] requires consent before patient creation and audits changes without personal values', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar);

    Livewire::test(PatientForm::class)
        ->set('form.full_name', 'Pasien Contoh Consent')
        ->set('form.birth_date', '1990-01-02')
        ->set('form.phone', '081234567890')
        ->set('form.nik', '6543210987654321')
        ->call('save')
        ->assertHasErrors('privacyNoticeAccepted');

    Livewire::test(PatientForm::class)
        ->set('form.full_name', 'Pasien Contoh Consent')
        ->set('form.birth_date', '1990-01-02')
        ->set('form.phone', '081234567890')
        ->set('form.nik', '6543210987654321')
        ->set('privacyNoticeAccepted', true)
        ->call('save')
        ->assertRedirect(route('patients.index'));

    $patient = Patient::query()->where('full_name', 'Pasien Contoh Consent')->sole();
    $this->assertNotNull($patient->consent_at);
    $entry = AuditLog::query()->where('action', 'patient.created')->sole();

    expect($entry->metadata)->toBe(['fields' => ['full_name', 'birth_date', 'sex', 'phone', 'nik']])
        ->and($entry->toJson())->not->toContain('Pasien Contoh Consent', '6543210987654321', '081234567890');
});

it('[FR-03/FR-09] updates patient data through an action and audits only changed field names', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar);
    $patient = createExamplePatient($registrar);
    $updated = app(UpdatePatient::class)(
        $patient->id,
        [
            'full_name' => 'Pasien Contoh Diperbarui',
            'birth_date' => '1985-04-03',
            'sex' => Sex::Male,
            'phone' => '0812 0000 1234',
            'nik' => '6543210987654321',
        ],
        $registrar,
    );

    $entry = AuditLog::query()->where('action', 'patient.updated')->sole();
    expect($updated->full_name)->toBe('Pasien Contoh Diperbarui')
        ->and($updated->phone)->toBe('+6281200001234')
        ->and($updated->nik)->toBe('6543210987654321')
        ->and($entry->metadata)->toBe(['fields' => ['full_name', 'sex', 'phone', 'nik']])
        ->and($entry->toJson())->not->toContain('Pasien Contoh Diperbarui', '6543210987654321', '+6281200001234');
});

it('[NFR-01] keeps sensitive identifiers out of the edit form unless the operator enters a replacement', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar);
    $patient = createExamplePatient($registrar);

    $this->get(route('patients.edit', $patient->id))
        ->assertOk()
        ->assertSee('Ubah data pasien')
        ->assertSee('Nomor yang tersimpan tidak ditampilkan.');

    $component = Livewire::test(PatientForm::class, ['patientId' => $patient->id]);

    expect($component->get('form.phone'))->toBe('')
        ->and($component->get('form.nik'))->toBe('')
        ->and(AuditLog::query()->where('action', 'patient.viewed')->count())->toBe(2);

    app(UpdatePatient::class)(
        $patient->id,
        ['full_name' => 'Pasien Contoh Tetap', 'birth_date' => '1985-04-03', 'sex' => Sex::Female],
        $registrar,
    );

    expect($patient->fresh()->phone)->toBe('+6281234567890')
        ->and($patient->fresh()->nik)->toBe('1234567890123456');
});

it('[BR-08/NFR-01] allows only an administrator to soft delete a patient', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar);
    $patient = createExamplePatient($registrar);

    expect(fn () => app(DeletePatient::class)($patient->id, $registrar))
        ->toThrow(AuthorizationException::class);

    $admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($admin);
    app(DeletePatient::class)($patient->id, $admin);

    expect(Patient::query()->find($patient->id))->toBeNull()
        ->and(Patient::withTrashed()->find($patient->id)?->deleted_at)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'patient.deleted')->count())->toBe(1);
});

it('[FR-03/NFR-01] rejects duplicate NIK identifiers without recording their value', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($admin);
    createExamplePatient($admin, 'Pasien Contoh Satu');

    expect(fn () => app(CreatePatient::class)(
        'Pasien Contoh Dua', '1980-01-01', null, null, '1234567890123456', true, $admin,
    ))->toThrow(DuplicatePatientIdentifierException::class);

    expect(AuditLog::query()->where('action', 'patient.created')->count())->toBe(1)
        ->and(AuditLog::query()->get()->pluck('metadata')->flatten()->all())->not->toContain('1234567890123456');
});

it('[NFR-01] limits patient search results to twenty records', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar);
    Patient::factory()->count(25)->create(['full_name' => 'Pasien Contoh Batas']);

    expect(app(SearchPatients::class)('Pasien Contoh Batas', $registrar))->toHaveCount(20);
});

it('[NFR-01/FR-09] throttles patient search by user and IP without adding search terms to audit metadata', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $this->actingAs($registrar);
    $search = app(SearchPatients::class);

    for ($attempt = 0; $attempt < 30; $attempt++) {
        $search('Tidak Ada Pasien '.$attempt, $registrar);
    }

    expect(fn () => $search('1234567890123456', $registrar))
        ->toThrow(PatientSearchThrottledException::class);

    foreach (AuditLog::query()->where('action', 'patient.searched')->get() as $entry) {
        expect($entry->metadata)->toBeNull()
            ->and($entry->toJson())->not->toContain('Tidak Ada Pasien', '1234567890123456');
    }
});
