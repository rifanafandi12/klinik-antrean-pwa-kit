<?php

declare(strict_types=1);

use App\Services\RouteSecurityInventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;

uses(RefreshDatabase::class);

it('[NFR-01] inventories every Laravel route and explicitly lists the public portal and static offline access', function (): void {
    $inventory = app(RouteSecurityInventory::class);
    $uploadRoute = app('router')->getRoutes()->getByName('livewire.upload-file')
        ?? throw new RuntimeException('Rute unggah Livewire tidak ditemukan.');
    $publicPortalRoute = app('router')->getRoutes()->getByName('public.home')
        ?? throw new RuntimeException('Rute portal publik tidak ditemukan.');

    expect($inventory->unprotectedRoutes())->toBeEmpty()
        ->and($inventory->isExplicitlyPublic($publicPortalRoute))->toBeTrue()
        ->and($publicPortalRoute->uri())->toBe('/')
        ->and(RouteSecurityInventory::PUBLIC_STATIC_PATHS)->toContain('/offline.html')
        ->and(file_exists(public_path('offline.html')))->toBeTrue()
        ->and($uploadRoute)->toBeInstanceOf(Route::class)
        ->and($inventory->isProtected($uploadRoute))->toBeTrue();
});

it('[NFR-01] route inventory reports a newly added route without authentication or a public exception', function (): void {
    $unprotectedRoute = new Route(['GET'], 'unprotected-test-route', fn (): string => 'test');
    $unprotectedRoute->name('test.unprotected');

    expect(app(RouteSecurityInventory::class)->unprotectedRoutes([$unprotectedRoute]))
        ->toBe(['GET|HEAD unprotected-test-route']);
});
