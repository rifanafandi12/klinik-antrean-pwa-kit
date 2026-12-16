<?php

declare(strict_types=1);

use App\Livewire\PublicRegistration;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\Setting;
use App\Services\PatientIdentifierHasher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function prepareOnlineRegistration(int $quota = 20): Poli
{
    Setting::query()->updateOrCreate(['key' => 'online_registration_cutoff'], ['value' => '07:30', 'is_active' => true]);
    Setting::query()->updateOrCreate(['key' => 'default_daily_quota'], ['value' => '20', 'is_active' => true]);

    return Poli::factory()->create(['daily_quota' => $quota]);
}

function submitOnlineRegistration(Poli $poli, string $phone = '081234567890', string $nik = ''): Testable
{
    return Livewire::test(PublicRegistration::class)
        ->set('form.full_name', 'Pasien Contoh Online')
        ->set('form.birth_date', '1990-01-02')
        ->set('form.phone', $phone)
        ->set('form.nik', $nik)
        ->set('form.poli_id', (string) $poli->id)
        ->set('privacyNoticeAccepted', true)
        ->call('submit');
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-16 06:00:00', 'Asia/Jakarta'));
});

it('[FR-10/NFR-01] creates a separate unverified patient and ticket without matching an existing NIK', function (): void {
    $poli = prepareOnlineRegistration();
    $hasher = app(PatientIdentifierHasher::class);
    Patient::factory()->create([
        'full_name' => 'Pasien Contoh Terdaftar',
        'phone' => '+6281234567891',
        'nik' => '1234567890123456',
        'nik_hash' => $hasher->nikHash('1234567890123456'),
    ]);

    $component = submitOnlineRegistration($poli, '0812 3456 7891', '1234567890123456')
        ->assertHasNoErrors()
        ->assertSee('Pendaftaran diterima.');

    $newPatient = Patient::query()->where('full_name', 'Pasien Contoh Online')->sole();
    expect(Patient::query()->count())->toBe(2)
        ->and($newPatient->verified_at)->toBeNull()
        ->and($newPatient->nik)->toBeNull()
        ->and($newPatient->phone)->toBe('+6281234567891')
        ->and(QueueTicket::query()->count())->toBe(1)
        ->and($component->get('ticketUrl'))->toContain('/tiket/');
    $component->assertDontSee('Pasien Contoh Terdaftar')->assertDontSee('1234567890123456');
    expect(AuditLog::query()->get()->toJson())->not->toContain('Pasien Contoh Terdaftar', '+6281234567891', '1234567890123456');
});

it('[FR-10] rejects online registrations after the cutoff and when poli quota is full', function (): void {
    $poli = prepareOnlineRegistration(1);
    submitOnlineRegistration($poli)->assertHasNoErrors();
    submitOnlineRegistration($poli, '081234567891')
        ->assertHasErrors('registration')
        ->assertDontSee('nomor telepon sudah terdaftar');

    $this->travelTo(CarbonImmutable::parse('2026-12-16 07:31:00', 'Asia/Jakarta'));
    submitOnlineRegistration($poli, '081234567892')->assertHasErrors('registration');
    expect(Patient::query()->count())->toBe(1);
});

it('[FR-10] rate limits online registration by IP and HMAC phone identifier', function (): void {
    $poli = prepareOnlineRegistration();
    for ($attempt = 0; $attempt < 3; $attempt++) {
        submitOnlineRegistration($poli, '081234567890')->assertHasNoErrors();
    }
    submitOnlineRegistration($poli, '081234567890')->assertHasErrors('registration');

    $this->travelTo(CarbonImmutable::parse('2026-12-16 06:00:00', 'Asia/Jakarta'));
    $ipLimiter = 'online-ip:'.hash_hmac('sha256', '127.0.0.1', (string) config('app.key'));
    RateLimiter::clear($ipLimiter);
    $poli = prepareOnlineRegistration(20);
    for ($attempt = 0; $attempt < 5; $attempt++) {
        submitOnlineRegistration($poli, '08123456780'.(string) $attempt)->assertHasNoErrors();
    }
    submitOnlineRegistration($poli, '081234567899')->assertHasErrors('registration');
});

it('[FR-10] does not create a patient when the honeypot is filled', function (): void {
    prepareOnlineRegistration();
    Livewire::test(PublicRegistration::class)
        ->set('website', 'bot')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Permintaan pendaftaran diterima.');

    expect(Patient::query()->count())->toBe(0)
        ->and(QueueTicket::query()->count())->toBe(0);
});
