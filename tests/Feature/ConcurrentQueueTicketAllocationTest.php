<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Tests\Support\ConcurrentQueueRegistrationAttempt;

uses(DatabaseMigrations::class);

it('[FR-05] allocates 20 consecutive unique numbers in concurrent MySQL processes', function (): void {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Uji row lock lintas proses membutuhkan MySQL 8; SQLite tidak menyediakan semantik lock baris yang sama.');
    }

    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $poli = Poli::factory()->create();
    $patients = Patient::factory()->count(20)->create();
    $tasks = $patients->map(fn (Patient $patient) => ConcurrentQueueRegistrationAttempt::closure([
        'patient_id' => (int) $patient->getKey(),
        'poli_id' => (int) $poli->getKey(),
        'user_id' => (int) $registrar->getKey(),
        'visit_date' => now('Asia/Jakarta')->toDateString(),
    ]))->all();

    $results = Concurrency::driver('process')->run($tasks, 180);
    sort($results);

    expect($results)->toBe(range(1, 20))
        ->and(QueueTicket::query()->where('poli_id', $poli->getKey())->count())->toBe(20)
        ->and((int) DB::table('queue_counters')->where('poli_id', $poli->getKey())->value('last_number'))->toBe(20)
        ->and(AuditLog::query()->where('action', 'ticket.issued')->count())->toBe(20);
});
