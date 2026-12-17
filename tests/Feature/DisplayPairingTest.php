<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Livewire\Admin\MasterData;
use App\Models\AuditLog;
use App\Models\DisplayPairing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Cookie;

uses(RefreshDatabase::class);

it('[NFR-01] creates a one-time ten-minute display pairing without auditing its secret', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $component = Livewire::actingAs($admin)->test(MasterData::class, ['resource' => 'pengaturan'])
        ->call('createDisplayPairing')
        ->assertHasNoErrors()
        ->assertSee('hanya dapat digunakan sekali');

    $url = $component->get('displayPairingUrl');
    $path = parse_url($url, PHP_URL_PATH);
    $token = basename(is_string($path) ? $path : '');
    $pairing = DisplayPairing::query()->sole();

    expect($token)->toMatch('/^[A-Za-z0-9]{64}$/')
        ->and($url)->toContain('/display/pair/'.$token)
        ->and($url)->not->toContain('?key=')
        ->and($pairing->pairing_token_hash)->toBe(hash('sha256', $token))
        ->and($pairing->pairing_token_hash)->not->toContain($token)
        ->and($pairing->pairing_expires_at->greaterThan(now()->addMinutes(9)))->toBeTrue()
        ->and($pairing->pairing_expires_at->lessThan(now()->addMinutes(11)))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'display.pairing_created')->sole()->toJson())->not->toContain($token);

    $response = $this->get(route('public.display.pair', ['token' => $token]));
    $response->assertRedirect(route('public.display'))
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    $cookie = $response->getCookie(DisplayPairing::COOKIE_NAME);
    expect($cookie)->toBeInstanceOf(Cookie::class)
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->isSecure())->toBeFalse()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getPath())->toBe('/display')
        ->and($this->withCookie(DisplayPairing::COOKIE_NAME, $cookie->getValue())->get('/display')->assertOk()->assertSee('Aktifkan layar penuh'));

    $this->withCookie(DisplayPairing::COOKIE_NAME, $cookie->getValue())
        ->get('/display?key='.str_repeat('a', 64))
        ->assertNotFound();
    $this->withCookie(DisplayPairing::COOKIE_NAME, $cookie->getValue())
        ->getJson('/display/data?key='.str_repeat('a', 64))
        ->assertNotFound();

    $this->get(route('public.display.pair', ['token' => $token]))->assertNotFound();
});

it('[NFR-01] rejects expired pairing links and lets an admin revoke paired kiosk cookies', function (): void {
    $expiredToken = str_repeat('e', 64);
    DisplayPairing::query()->create([
        'pairing_token_hash' => hash('sha256', $expiredToken),
        'pairing_expires_at' => now()->subSecond(),
    ]);
    $this->get(route('public.display.pair', ['token' => $expiredToken]))->assertNotFound();

    $admin = User::factory()->create(['role' => Role::Admin]);
    $component = Livewire::actingAs($admin)->test(MasterData::class, ['resource' => 'pengaturan'])
        ->call('createDisplayPairing');
    $url = $component->get('displayPairingUrl');
    $path = parse_url($url, PHP_URL_PATH);
    $token = basename(is_string($path) ? $path : '');
    $pairingResponse = $this->get(route('public.display.pair', ['token' => $token]));
    $cookie = $pairingResponse->getCookie(DisplayPairing::COOKIE_NAME);
    expect($cookie)->toBeInstanceOf(Cookie::class);

    $this->withCookie(DisplayPairing::COOKIE_NAME, $cookie->getValue())->get('/display')->assertOk();

    Livewire::actingAs($admin)->test(MasterData::class, ['resource' => 'pengaturan'])
        ->call('revokeDisplayPairings')
        ->assertSee('Seluruh pairing layar telah dicabut.');

    $this->withCookie(DisplayPairing::COOKIE_NAME, $cookie->getValue())->get('/display')->assertNotFound();
    expect(AuditLog::query()->where('action', 'display.pairings_revoked')->count())->toBe(1);
});

it('[NFR-01] no longer accepts a display access key in the URL', function (): void {
    $this->get('/display?key='.str_repeat('a', 64))->assertNotFound();
    $this->getJson('/display/data?key='.str_repeat('a', 64))->assertNotFound();
});

it('[NFR-01] marks the kiosk cookie Secure in production', function (): void {
    config(['app.env' => 'production']);
    $admin = User::factory()->create(['role' => Role::Admin]);
    $component = Livewire::actingAs($admin)->test(MasterData::class, ['resource' => 'pengaturan'])
        ->call('createDisplayPairing');
    $url = $component->get('displayPairingUrl');
    $path = parse_url($url, PHP_URL_PATH);
    $token = basename(is_string($path) ? $path : '');
    $response = $this->get(route('public.display.pair', ['token' => $token]));
    $cookie = $response->getCookie(DisplayPairing::COOKIE_NAME);

    expect($cookie)->toBeInstanceOf(Cookie::class)->and($cookie->isSecure())->toBeTrue();
});
