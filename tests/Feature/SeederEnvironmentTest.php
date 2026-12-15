<?php

declare(strict_types=1);

use App\Models\Poli;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

it('does not create sample accounts from any seeder in production', function (): void {
    config(['app.env' => 'production']);

    Artisan::call('db:seed', ['--class' => DatabaseSeeder::class]);
    Artisan::call('db:seed', ['--class' => MasterDataSeeder::class]);
    Artisan::call('db:seed', ['--class' => UserSeeder::class]);

    expect(User::query()->count())->toBe(0)
        ->and(Poli::query()->count())->toBe(0);
});

it('keeps the first-admin command explicit to production', function (): void {
    config(['app.env' => 'testing']);

    expect(Artisan::call('app:create-initial-admin'))->toBe(1)
        ->and(User::query()->count())->toBe(0);
});
