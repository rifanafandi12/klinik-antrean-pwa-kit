<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the authenticated Indonesian home page', function (): void {
    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertOk()
        ->assertSee('lang="id"', false)
        ->assertSee('Selamat datang')
        ->assertSee('Pilih menu sesuai peran Anda')
        ->assertSee('Keluar');
});

it('uses the Indonesian locale and clinic timezone', function (): void {
    expect(config('app.locale'))->toBe('id')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta');
});
