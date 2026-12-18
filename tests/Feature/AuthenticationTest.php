<?php

declare(strict_types=1);

use App\Actions\Auth\AuthenticateUser;
use App\Enums\AuthenticationResult;
use App\Enums\Role;
use App\Livewire\Account\ChangePassword;
use App\Livewire\Auth\Login;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('redirects guests from every private area to the Indonesian login page', function (): void {
    foreach (['/dashboard', '/admin/poli', '/admin/pengguna', '/admin/audit', '/akun/kata-sandi'] as $path) {
        $this->get($path)->assertRedirect(route('login'));
    }

    $this->get('/')->assertOk()->assertSee('Daftar Online');
    $this->get(route('login'))->assertOk()->assertSee('Masuk ke ruang kerja');
});

it('authenticates active users, regenerates their session and records a safe audit event', function (): void {
    $user = User::factory()->create([
        'email' => 'petugas@example.test',
        'password' => 'clinicpasswordexamplelong',
        'role' => Role::Registrar,
    ]);
    $session = app('session')->driver();
    $oldSessionId = $session->getId();
    $request = Request::create(route('login'), 'POST', [], [], [], ['REMOTE_ADDR' => '192.0.2.1']);
    $request->setLaravelSession($session);

    expect(app(AuthenticateUser::class)($user->email, 'clinicpasswordexamplelong', $request))
        ->toBe(AuthenticationResult::Authenticated);

    $this->assertAuthenticatedAs($user);
    expect($session->getId())->not->toBe($oldSessionId)
        ->and($user->fresh()->last_login_at)->not->toBeNull();

    $entry = AuditLog::query()->where('action', 'auth.login')->sole();
    expect($entry->user_id)->toBe($user->id)
        ->and($entry->metadata)->toBeNull()
        ->and($entry->toJson())->not->toContain('clinic-password-example-123', $user->email);
});

it('redirects a successful login to the protected staff dashboard', function (): void {
    $this->mock(AuthenticateUser::class)
        ->shouldReceive('__invoke')
        ->once()
        ->andReturn(AuthenticationResult::Authenticated);

    Livewire::test(Login::class)
        ->set('email', 'dashboard-redirect@example.test')
        ->set('password', 'clinicpasswordexamplelong')
        ->call('login')
        ->assertRedirect(route('home'));
});

it('uses the same failure message for unknown email, incorrect password and inactive accounts', function (): void {
    $inactive = User::factory()->create([
        'email' => 'nonaktif@example.test', 'password' => 'clinic-password-example-123',
        'role' => Role::Registrar, 'is_active' => false,
    ]);

    $inactiveAttempt = Livewire::test(Login::class)
        ->set('email', $inactive->email)
        ->set('password', 'clinic-password-example-123')
        ->call('login')
        ->assertSee('Alamat surel atau kata sandi tidak cocok.');

    $unknownAttempt = Livewire::test(Login::class)
        ->set('email', 'tidak-ada@example.test')
        ->set('password', 'clinic-password-example-123')
        ->call('login')
        ->assertSee('Alamat surel atau kata sandi tidak cocok.');

    expect($inactiveAttempt->html())->toContain('Alamat surel atau kata sandi tidak cocok.')
        ->and($unknownAttempt->html())->toContain('Alamat surel atau kata sandi tidak cocok.')
        ->and(Auth::check())->toBeFalse();

    $failed = AuditLog::query()->where('action', 'auth.failed')->get();
    expect($failed)->toHaveCount(2);
    foreach ($failed as $entry) {
        expect($entry->user_id)->toBeNull()
            ->and($entry->metadata)->toBeNull()
            ->and($entry->toJson())->not->toContain('tidak-ada@example.test', 'nonaktif@example.test', 'clinic-password-example-123');
    }
});

it('throttles login attempts independently by email and by IP address', function (): void {
    $email = 'sasaran@example.test';
    $key = (string) config('app.key');
    $emailKey = 'login:email:'.hash_hmac('sha256', $email, $key);
    $firstIpKey = 'login:ip:'.hash_hmac('sha256', '192.0.2.10', $key);
    $secondIpKey = 'login:ip:'.hash_hmac('sha256', '192.0.2.11', $key);

    RateLimiter::clear($emailKey);
    RateLimiter::clear($firstIpKey);
    RateLimiter::clear($secondIpKey);
    request()->server->set('REMOTE_ADDR', '192.0.2.10');

    for ($attempt = 0; $attempt < 4; $attempt++) {
        Livewire::test(Login::class)->set('email', $email)->set('password', 'salah')->call('login');
    }

    request()->server->set('REMOTE_ADDR', '192.0.2.11');
    Livewire::test(Login::class)->set('email', $email)->set('password', 'salah')->call('login');
    Livewire::test(Login::class)
        ->set('email', $email)
        ->set('password', 'salah')
        ->call('login')
        ->assertSee('Terlalu banyak percobaan masuk.');

    RateLimiter::clear($emailKey);
    RateLimiter::clear($firstIpKey);
    $sharedIpKey = 'login:ip:'.hash_hmac('sha256', '198.51.100.5', $key);
    RateLimiter::clear($sharedIpKey);
    request()->server->set('REMOTE_ADDR', '198.51.100.5');
    for ($attempt = 0; $attempt < 5; $attempt++) {
        Livewire::test(Login::class)
            ->set('email', 'sasaran-'.$attempt.'@example.test')
            ->set('password', 'salah')
            ->call('login');
    }
    Livewire::test(Login::class)
        ->set('email', 'sasaran-baru@example.test')
        ->set('password', 'salah')
        ->call('login')
        ->assertSee('Terlalu banyak percobaan masuk.');
});

it('records logout and invalidates the authenticated session', function (): void {
    $user = User::factory()->create(['role' => Role::Nurse]);
    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest();
    expect(AuditLog::query()->where('action', 'auth.logout')->sole()->user_id)->toBe($user->id);
});

it('ends an existing session after the account is deactivated', function (): void {
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($user)->get(route('home'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('lets an active user change their own password without logging the values', function (): void {
    $user = User::factory()->create(['password' => 'current-password-example']);
    $this->actingAs($user);

    Livewire::test(ChangePassword::class)
        ->set('currentPassword', 'current-password-example')
        ->set('password', 'newpasswordexamplelong')
        ->set('password_confirmation', 'newpasswordexamplelong')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Kata sandi berhasil diperbarui.');

    expect(Hash::check('newpasswordexamplelong', $user->fresh()->password))->toBeTrue();
    $entry = AuditLog::query()->where('action', 'user.updated')->sole();
    expect($entry->metadata)->toBeNull()
        ->and($entry->toJson())->not->toContain('current-password-example', 'newpasswordexamplelong');
});

it('rejects a new password shorter than twelve characters', function (): void {
    $user = User::factory()->create(['password' => 'current-password-example']);
    $this->actingAs($user);

    Livewire::test(ChangePassword::class)
        ->set('currentPassword', 'current-password-example')
        ->set('password', 'shortpass')
        ->set('password_confirmation', 'shortpass')
        ->call('save')
        ->assertHasErrors('password')
        ->assertSee('Kata sandi baru minimal 12 karakter.');
});

it('adds security headers and sends HSTS only when the configured environment is production', function (): void {
    expect(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax')
        ->and(config('session.secure'))->toBeFalse();

    config(['app.env' => 'local']);

    $localResponse = $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    expect($localResponse->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'")
        ->and($localResponse->headers->get('Content-Security-Policy'))->not->toContain("'unsafe-eval'")
        ->and($localResponse->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'unsafe-inline' http://localhost:5173 http://127.0.0.1:5173")
        ->and($localResponse->headers->get('Content-Security-Policy'))->toContain("style-src 'self' 'unsafe-inline' http://localhost:5173 http://127.0.0.1:5173")
        ->and($localResponse->headers->get('Content-Security-Policy'))->toContain("connect-src 'self' ws://localhost:5173 ws://127.0.0.1:5173")
        ->and($localResponse->headers->get('Content-Security-Policy'))->not->toContain('[::1]')
        ->and(config('livewire.csp_safe'))->toBeTrue()
        ->and($localResponse)->assertHeader('Cache-Control', 'no-store, private')
        ->and($localResponse->getContent())->toContain('-csp')
        ->and($localResponse->headers->has('Strict-Transport-Security'))->toBeFalse();

    config(['app.env' => 'production']);
    $productionResponse = $this->get(route('home'))->assertHeader('Strict-Transport-Security', 'max-age=31536000');

    expect($productionResponse->headers->get('Content-Security-Policy'))->not->toContain('5173');
});

it('[NFR-07] associates login labels with controls and preserves keyboard access to the skip link', function (): void {
    $response = $this->get(route('login'))->assertOk();

    $response->assertSee('href="#konten"', false)
        ->assertSee('<label for="email"', false)
        ->assertSee('<input id="email"', false)
        ->assertSee('<label for="password"', false)
        ->assertSee('<input id="password"', false)
        ->assertDontSee('autofocus', false);
});
