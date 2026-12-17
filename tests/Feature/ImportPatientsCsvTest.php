<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\Patient;
use App\Services\PatientIdentifierHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function patientImportFixture(): string
{
    return base_path('tests/fixtures/patients-import-sample.csv');
}

it('[FR-03/NFR-01] dry-run validates import rows without creating patient or audit data', function (): void {
    expect(Artisan::call('patients:import-csv', [
        'file' => patientImportFixture(),
        '--dry-run' => true,
        '--chunk' => 2,
    ]))->toBe(1);

    $output = Artisan::output();
    expect($output)->toContain('Baris diperiksa: 6; siap diimpor: 2; berhasil diimpor: 0; duplikat dilewati: 2; gagal: 2.')
        ->and($output)->toContain('Baris 6: tanggal lahir harus valid')
        ->and($output)->toContain('Baris 7: NIK harus berisi 16 digit atau kosong.')
        ->and($output)->not->toContain('Pasien Contoh', '080000000001', '0000000000000001')
        ->and(Patient::withTrashed()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);
});

it('[FR-03/FR-09/NFR-01] imports valid rows idempotently with encrypted identifiers and privacy-safe audit', function (): void {
    expect(Artisan::call('patients:import-csv', ['file' => patientImportFixture(), '--chunk' => 2]))
        ->toBe(1);

    $firstRun = Artisan::output();
    expect($firstRun)->toContain('Baris diperiksa: 6; siap diimpor: 2; berhasil diimpor: 2; duplikat dilewati: 2; gagal: 2.')
        ->and($firstRun)->not->toContain('Pasien Contoh', '080000000001', '0000000000000001');

    expect(Artisan::call('patients:import-csv', ['file' => patientImportFixture()]))->toBe(1);
    $secondRun = Artisan::output();
    $patient = Patient::query()->where('full_name', 'Pasien Contoh Impor A')->sole();
    $rawPatient = DB::table('patients')->where('id', $patient->getKey())->first();
    $events = AuditLog::query()->where('action', 'patient.imported')->get();

    expect($secondRun)->toContain('Baris diperiksa: 6; siap diimpor: 0; berhasil diimpor: 0; duplikat dilewati: 4; gagal: 2.')
        ->and(Patient::withTrashed()->count())->toBe(2)
        ->and($patient->consent_at)->toBeNull()
        ->and($patient->verified_at)->toBeNull()
        ->and($rawPatient->phone)->not->toBe($patient->phone)
        ->and($rawPatient->nik)->not->toBe('0000000000000001')
        ->and($rawPatient->phone_hash)->toBe(app(PatientIdentifierHasher::class)->phoneHash('080000000001'))
        ->and($rawPatient->nik_hash)->toBe(app(PatientIdentifierHasher::class)->nikHash('0000000000000001'))
        ->and($events)->toHaveCount(2);

    foreach ($events as $event) {
        expect($event->toJson())->not->toContain('Pasien Contoh', '080000000001', '0000000000000001');
    }
});

it('[NFR-01] refuses production CSV imports unless the explicit confirmation flag is provided', function (): void {
    config(['app.env' => 'production']);

    expect(Artisan::call('patients:import-csv', ['file' => patientImportFixture()]))->toBe(1)
        ->and(Artisan::output())->toContain('--i-understand-production')
        ->and(Patient::withTrashed()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);

    expect(Artisan::call('patients:import-csv', [
        'file' => patientImportFixture(),
        '--dry-run' => true,
        '--i-understand-production' => true,
    ]))->toBe(1)
        ->and(Artisan::output())->toContain('Mode dry-run aktif')
        ->and(Patient::withTrashed()->count())->toBe(0);
});

it('[FR-03] reports a malformed file without disclosing its path or row values', function (): void {
    expect(Artisan::call('patients:import-csv', [
        'file' => base_path('tests/fixtures/missing-patient-source.csv'),
    ]))->toBe(1);

    expect(Artisan::output())->toBe('Berkas CSV tidak dapat dibuka.'.PHP_EOL)
        ->and(Patient::withTrashed()->count())->toBe(0);
});
