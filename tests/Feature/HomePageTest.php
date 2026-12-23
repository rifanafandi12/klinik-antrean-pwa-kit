<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Enums\VisitSource;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use App\Services\DashboardSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('shows a public portal with an explicit data-free tile allow-list', function (): void {
    Setting::query()->create(['key' => 'clinic_name', 'value' => 'Klinik Contoh Portofolio', 'is_active' => true]);
    Patient::factory()->create([
        'full_name' => 'NAMA-PORTAL-SENTINEL',
        'birth_date' => '1990-01-02',
        'phone' => '+6281234567890',
        'nik' => '1234567890123456',
    ]);

    $response = $this->get('/')->assertOk()->assertSee('lang="id"', false);
    $document = new DOMDocument;
    $previousErrorMode = libxml_use_internal_errors(true);
    $document->loadHTML($response->getContent(), LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorMode);
    $xpath = new DOMXPath($document);
    $nodes = $xpath->query('//*[@data-public-portal-item]');
    $items = [];

    foreach ($nodes ?: [] as $node) {
        if ($node instanceof DOMElement) {
            $items[$node->getAttribute('data-public-portal-item')] = trim($node->textContent);
        }
    }

    expect(array_keys($items))->toBe(['registration', 'ticket', 'staff-login'])
        ->and($response->getContent())->toContain('Klinik Contoh Portofolio')
        ->and($response->getContent())->toContain('Daftar Online', 'Cek Tiket', 'Masuk Petugas')
        ->and($response->getContent())->not->toContain('NAMA-PORTAL-SENTINEL', '1234567890123456', '+6281234567890', '1990-01-02', 'Antrean per poli', 'data-user-menu');

    $paths = [];
    foreach ($xpath->query('//a[@href]') ?: [] as $link) {
        if ($link instanceof DOMElement) {
            $paths[] = parse_url($link->getAttribute('href'), PHP_URL_PATH) ?: $link->getAttribute('href');
        }
    }
    expect($paths)->toBe(['#konten', '/daftar', '/login']);
});

it('renders dialog styling hooks for centered desktop dialogs and the mobile sheet', function (): void {
    $this->get('/')->assertOk()->assertSee('ticket-lookup-dialog', false)->assertSee('ui-dialog', false);

    $user = User::factory()->create(['role' => Role::Admin]);
    $dashboard = $this->actingAs($user)->get('/dashboard')->assertOk();
    $styles = file_get_contents(resource_path('css/app.css')) ?: '';

    expect($dashboard->getContent())->toContain('ui-dialog', 'ui-command-dialog', 'ui-mobile-sheet')
        ->and($styles)->toContain('.ui-dialog {', 'position: fixed;', 'inset: 0;', 'margin: auto;');
});

it('keeps the portal and dashboard in a light-only color scheme', function (): void {
    $portal = $this->get('/')->assertOk();
    $user = User::factory()->create(['role' => Role::Admin]);
    $dashboard = $this->actingAs($user)->get('/dashboard')->assertOk();
    $styles = file_get_contents(resource_path('css/app.css')) ?: '';
    $scripts = file_get_contents(resource_path('js/app.js')) ?: '';
    $display = file_get_contents(resource_path('views/public/display.blade.php')) ?: '';
    $offline = file_get_contents(public_path('offline.html')) ?: '';

    foreach ([$portal->getContent(), $dashboard->getContent()] as $page) {
        expect($page)->toContain('<meta name="color-scheme" content="light">')
            ->not->toContain('data-theme-select', 'value="dark"', 'content="light dark"');
    }

    expect($styles)->not->toContain('prefers-color-scheme', 'data-theme', 'color-scheme: dark')
        ->and($scripts)->not->toContain('klinik-theme', 'data-theme-select', 'validThemes')
        ->and($display)->toContain('color-scheme: light')->not->toContain('color-scheme: dark', '#0f172a', '#1e293b')
        ->and($offline)->toContain('color-scheme: light')->not->toContain('prefers-color-scheme: dark');
});

it('redirects authenticated users from the public root to the protected dashboard', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/')->assertRedirect(route('home'));
    $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Selamat datang');
});

it('requires authentication for the dashboard and preserves role-specific mobile navigation', function (): void {
    $this->get('/dashboard')->assertRedirect(route('login'));
    $expectedLabels = [
        Role::Admin->value => ['Beranda', 'Antrean', 'Pasien', 'Menu'],
        Role::Registrar->value => ['Beranda', 'Pasien', 'Antrean', 'Menu'],
        Role::Nurse->value => ['Beranda', 'Antrean', 'Menu'],
        Role::Manager->value => ['Beranda', 'Laporan', 'Menu'],
    ];
    $expectedTiles = [
        Role::Admin->value => ['queue', 'patients', 'visits', 'reports', 'master-data', 'users', 'audit'],
        Role::Registrar->value => ['queue', 'patients', 'visits'],
        Role::Nurse->value => ['queue'],
        Role::Manager->value => ['reports'],
    ];
    $tileRoutes = [
        'queue' => route('queue.index'),
        'patients' => route('patients.index'),
        'visits' => route('visits.create'),
        'reports' => route('reports.index'),
        'master-data' => route('admin.master-data', ['resource' => 'poli']),
        'users' => route('admin.users'),
        'audit' => route('admin.audit'),
    ];
    $expectedMobileMenuPaths = [
        Role::Admin->value => ['/kunjungan/baru', '/admin/poli', '/admin/loket', '/admin/dokter', '/admin/jadwal-dokter', '/admin/pengaturan', '/admin/pengguna', '/admin/audit', '/akun/kata-sandi'],
        Role::Registrar->value => ['/kunjungan/baru', '/akun/kata-sandi'],
        Role::Nurse->value => ['/akun/kata-sandi'],
        Role::Manager->value => ['/akun/kata-sandi'],
    ];

    foreach (Role::cases() as $role) {
        $user = User::factory()->create(['role' => $role]);
        $response = $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('wire:poll.30s', false)
            ->assertSee('data-user-menu', false)
            ->assertSee($role->label());
        $document = new DOMDocument;
        $previousErrorMode = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent(), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);
        $xpath = new DOMXPath($document);
        $nav = $xpath->query('//nav[@aria-label="Navigasi cepat"]')->item(0);
        $labels = [];

        if ($nav instanceof DOMElement) {
            foreach ($xpath->query('.//a|.//button', $nav) ?: [] as $item) {
                if ($item instanceof DOMElement) {
                    $labels[] = trim($item->textContent);
                }
            }
        }

        expect($labels)->toBe($expectedLabels[$role->value]);

        $tilePaths = [];
        foreach ($xpath->query('//*[@data-dashboard-tile]') ?: [] as $tile) {
            if ($tile instanceof DOMElement) {
                $tilePaths[$tile->getAttribute('data-dashboard-tile')] = parse_url($tile->getAttribute('href'), PHP_URL_PATH);
            }
        }

        expect(array_keys($tilePaths))->toBe($expectedTiles[$role->value]);
        foreach ($tilePaths as $tile => $path) {
            expect($path)->toBe(parse_url($tileRoutes[$tile], PHP_URL_PATH));
            $this->actingAs($user)->get($path)->assertOk();
        }

        $mobileMenu = $xpath->query('//nav[@aria-label="Menu petugas seluler"]')->item(0);
        $mobileMenuPaths = [];
        if ($mobileMenu instanceof DOMElement) {
            foreach ($xpath->query('.//a[@href]', $mobileMenu) ?: [] as $link) {
                if ($link instanceof DOMElement) {
                    $mobileMenuPaths[] = parse_url($link->getAttribute('href'), PHP_URL_PATH);
                }
            }
        }

        expect($mobileMenuPaths)->toBe($expectedMobileMenuPaths[$role->value]);
        foreach ($mobileMenuPaths as $path) {
            $this->actingAs($user)->get($path)->assertOk();
        }
    }
});

it('marks the active staff destination with aria-current in desktop and mobile navigation', function (): void {
    $user = User::factory()->create(['role' => Role::Admin]);
    $response = $this->actingAs($user)->get(route('home'))->assertOk();
    $document = new DOMDocument;
    $previousErrorMode = libxml_use_internal_errors(true);
    $document->loadHTML($response->getContent(), LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorMode);
    $xpath = new DOMXPath($document);
    $activeLinks = $xpath->query('//nav[@aria-label="Menu utama"]/a[@aria-current="page"] | //nav[@aria-label="Navigasi cepat"]//a[@aria-current="page"]');
    $paths = [];

    foreach ($activeLinks ?: [] as $link) {
        if ($link instanceof DOMElement) {
            $paths[] = parse_url($link->getAttribute('href'), PHP_URL_PATH);
        }
    }

    expect($paths)->toBe(['/dashboard', '/dashboard']);

    $patientResponse = $this->actingAs($user)->get(route('patients.index'))->assertOk();
    $patientDocument = new DOMDocument;
    $previousErrorMode = libxml_use_internal_errors(true);
    $patientDocument->loadHTML($patientResponse->getContent(), LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorMode);
    $patientXpath = new DOMXPath($patientDocument);
    $patientActiveLinks = $patientXpath->query('//nav[@aria-label="Menu utama"]/a[@aria-current="page"] | //nav[@aria-label="Navigasi cepat"]//a[@aria-current="page"]');
    $patientPaths = [];

    foreach ($patientActiveLinks ?: [] as $link) {
        if ($link instanceof DOMElement) {
            $patientPaths[] = parse_url($link->getAttribute('href'), PHP_URL_PATH);
        }
    }

    expect($patientPaths)->toBe(['/pasien', '/pasien']);

    $masterDataResponse = $this->actingAs($user)->get(route('admin.master-data', ['resource' => 'loket']))->assertOk();
    $masterDataDocument = new DOMDocument;
    $previousErrorMode = libxml_use_internal_errors(true);
    $masterDataDocument->loadHTML($masterDataResponse->getContent(), LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorMode);
    $masterDataXpath = new DOMXPath($masterDataDocument);
    $masterDataActiveLinks = $masterDataXpath->query('//nav[@aria-label="Menu utama"]/a[@aria-current="page"]');
    $masterDataPaths = [];

    foreach ($masterDataActiveLinks ?: [] as $link) {
        if ($link instanceof DOMElement) {
            $masterDataPaths[] = parse_url($link->getAttribute('href'), PHP_URL_PATH);
        }
    }

    expect($masterDataPaths)->toBe(['/admin/loket']);
});

it('renders aggregate dashboard data without patient fields or values', function (): void {
    $user = User::factory()->create(['role' => Role::Admin]);
    $patient = Patient::factory()->create([
        'patient_number' => 'PN-DASH-SENTINEL',
        'full_name' => 'NAMA-DASHBOARD-SENTINEL',
        'birth_date' => '1988-04-05',
        'phone' => '+628111222333',
        'nik' => '9876543210123456',
    ]);
    $poli = Poli::factory()->create(['name' => 'Poli Agregat Contoh']);
    $visit = Visit::query()->create([
        'patient_id' => $patient->id,
        'poli_id' => $poli->id,
        'visit_date' => now('Asia/Jakarta')->toDateString(),
        'source' => VisitSource::Counter,
        'created_by' => $user->id,
        'active_key' => null,
    ]);
    QueueTicket::query()->create([
        'visit_id' => $visit->id,
        'poli_id' => $poli->id,
        'queue_date' => now('Asia/Jakarta')->toDateString(),
        'number' => 1,
        'code' => 'TST-001',
        'status' => TicketStatus::Waiting,
        'priority' => 0,
        'public_token' => Str::random(40),
        'call_count' => 0,
        'registered_at' => now('Asia/Jakarta'),
    ]);

    $content = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();
    expect($content)->toContain('Poli Agregat Contoh', 'Kunjungan hari ini')
        ->and($content)->not->toContain('PN-DASH-SENTINEL', 'NAMA-DASHBOARD-SENTINEL', '9876543210123456', '+628111222333', '1988-04-05');
});

it('calculates the dashboard no-show rate and wait average from eligible tickets only', function (): void {
    $manager = User::factory()->create(['role' => Role::Manager]);
    $emptySummary = app(DashboardSummary::class)->for($manager);
    expect($emptySummary->noShowRate)->toBeNull()
        ->and($emptySummary->averageWaitMinutes)->toBeNull();

    $poli = Poli::factory()->create(['name' => 'Poli Hitung Contoh']);
    $statuses = [
        TicketStatus::Done,
        TicketStatus::Done,
        TicketStatus::NoShow,
        TicketStatus::Cancelled,
        TicketStatus::Serving,
        TicketStatus::Waiting,
    ];

    foreach ($statuses as $index => $status) {
        $patient = Patient::factory()->create();
        $visit = Visit::query()->create([
            'patient_id' => $patient->id,
            'poli_id' => $poli->id,
            'visit_date' => now('Asia/Jakarta')->toDateString(),
            'source' => VisitSource::Counter,
            'created_by' => $manager->id,
            'active_key' => null,
        ]);
        QueueTicket::query()->create([
            'visit_id' => $visit->id,
            'poli_id' => $poli->id,
            'queue_date' => now('Asia/Jakarta')->toDateString(),
            'number' => $index + 1,
            'code' => 'HTG-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
            'status' => $status,
            'priority' => 0,
            'public_token' => Str::random(40),
            'call_count' => 0,
            'registered_at' => now('Asia/Jakarta')->subMinutes(20),
            'called_at' => now('Asia/Jakarta')->subMinutes(10),
        ]);
    }

    expect(DB::table('queue_tickets')->count())->toBe(6)
        ->and(DB::table('queue_tickets')->whereRaw('date(queue_date) = ?', [now('Asia/Jakarta')->toDateString()])->count())->toBe(6);
    $summary = app(DashboardSummary::class)->for($manager);
    expect($summary->visitCount)->toBe(6)
        ->and($summary->noShowRate)->toBe('33,3 %')
        ->and($summary->averageWaitMinutes)->toBe(10.0)
        ->and($summary->cancelledCount)->toBe(1)
        ->and($summary->unfinishedCount)->toBe(2)
        ->and($summary->week)->toHaveCount(7);
});

it('uses the Indonesian locale and clinic timezone', function (): void {
    expect(config('app.locale'))->toBe('id')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta');
});
