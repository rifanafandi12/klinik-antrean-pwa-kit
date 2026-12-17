<?php

declare(strict_types=1);

use App\Models\Counter;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

it('[NFR-03] generates clearly fictional benchmark records idempotently in testing', function (): void {
    $poli = Poli::factory()->create(['code' => 'UMUM']);
    Counter::factory()->create(['poli_id' => $poli->getKey()]);
    $options = ['--patients' => 60, '--tickets-per-day' => 50, '--days' => 3];

    expect(Artisan::call('app:benchmark-data', $options))->toBe(0)
        ->and(Artisan::output())->toContain('pasien baru 60', 'tiket baru 150', 'untuk 3 hari.');

    expect(Patient::query()->where('patient_number', 'like', 'P-BENCH%')->count())->toBe(60)
        ->and(Patient::query()->where('full_name', 'like', 'Pasien Tolok Ukur %')->count())->toBe(60)
        ->and(Visit::query()->count())->toBe(150)
        ->and(QueueTicket::query()->count())->toBe(150)
        ->and(QueueTicket::query()->where('queue_date', now('Asia/Jakarta')->toDateString())->whereIn('status', ['called', 'serving'])->count())->toBeGreaterThan(0);

    expect(Artisan::call('app:benchmark-data', $options))->toBe(0)
        ->and(Artisan::output())->toContain('pasien baru 0', 'tiket baru 0', 'total benchmark 150')
        ->and(Patient::query()->where('patient_number', 'like', 'P-BENCH%')->count())->toBe(60)
        ->and(Visit::query()->count())->toBe(150)
        ->and(QueueTicket::query()->count())->toBe(150);
});

it('[NFR-01] refuses synthetic benchmark generation outside local and testing environments', function (): void {
    config(['app.env' => 'production']);

    expect(Artisan::call('app:benchmark-data', ['--patients' => 60, '--tickets-per-day' => 50, '--days' => 3]))
        ->toBe(1)
        ->and(Artisan::output())->toContain('local atau testing')
        ->and(Patient::query()->count())->toBe(0)
        ->and(Visit::query()->count())->toBe(0)
        ->and(QueueTicket::query()->count())->toBe(0);
});

it('[NFR-03] rejects invalid benchmark sizes without inserting data', function (): void {
    $poli = Poli::factory()->create(['code' => 'UMUM']);
    Counter::factory()->create(['poli_id' => $poli->getKey()]);

    expect(Artisan::call('app:benchmark-data', ['--patients' => 5, '--tickets-per-day' => 6, '--days' => 30]))
        ->toBe(1)
        ->and(Artisan::output())->toContain('tidak melebihi jumlah pasien')
        ->and(Patient::query()->count())->toBe(0)
        ->and(QueueTicket::query()->count())->toBe(0);
});
