<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Tests\Support\ConcurrentVisitAttempt;

uses(DatabaseMigrations::class);

it('[BR-02] serializes two simultaneous registrations so only one active visit is created', function (): void {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Uji konkurensi transaksi dijalankan pada profil MySQL.');
    }

    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $patient = Patient::factory()->create();
    $poli = Poli::factory()->create();
    $identifiers = [
        'patient_id' => $patient->id,
        'poli_id' => $poli->id,
        'user_id' => $registrar->id,
        'visit_date' => now()->toDateString(),
    ];

    $attempt = ConcurrentVisitAttempt::closure($identifiers);

    $results = Concurrency::run([$attempt, $attempt]);

    expect(collect($results)->sort()->values()->all())->toBe(['created', 'duplicate'])
        ->and(Visit::query()->where('patient_id', $patient->id)->whereNull('cancelled_at')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'visit.created')->count())->toBe(1);
});
