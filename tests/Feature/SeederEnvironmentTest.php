<?php

declare(strict_types=1);

use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\QueueDemoSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

it('does not create sample accounts from any seeder in production', function (): void {
    config(['app.env' => 'production']);

    Artisan::call('db:seed', ['--class' => DatabaseSeeder::class]);
    Artisan::call('db:seed', ['--class' => MasterDataSeeder::class]);
    Artisan::call('db:seed', ['--class' => UserSeeder::class]);
    Artisan::call('db:seed', ['--class' => QueueDemoSeeder::class]);

    expect(User::query()->count())->toBe(0)
        ->and(Poli::query()->count())->toBe(0)
        ->and(Patient::withTrashed()->count())->toBe(0);
});

it('creates clearly fictional patients and queue tickets idempotently in testing', function (): void {
    config(['app.env' => 'testing']);

    Artisan::call('db:seed', ['--class' => DatabaseSeeder::class]);
    $firstUserCount = User::query()->count();
    $firstPoliCount = Poli::query()->count();
    $firstPatientCount = Patient::withTrashed()->count();
    $firstVisitCount = Visit::query()->count();
    $firstTicketCount = QueueTicket::query()->count();
    Artisan::call('db:seed', ['--class' => DatabaseSeeder::class]);

    expect(User::query()->count())->toBe($firstUserCount)
        ->and(Poli::query()->count())->toBe($firstPoliCount)
        ->and(Patient::withTrashed()->count())->toBe(3)
        ->and($firstPatientCount)->toBe(3)
        ->and(Visit::query()->count())->toBe(3)
        ->and($firstVisitCount)->toBe(3)
        ->and(QueueTicket::query()->count())->toBe(3)
        ->and($firstTicketCount)->toBe(3)
        ->and(Patient::query()->where('full_name', 'like', 'Pasien Contoh %')->count())->toBe(3);
});

it('keeps the first-admin command explicit to production', function (): void {
    config(['app.env' => 'testing']);

    expect(Artisan::call('app:create-initial-admin'))->toBe(1)
        ->and(User::query()->count())->toBe(0);
});
