<?php

declare(strict_types=1);

use App\Enums\TicketStatus;
use App\Enums\VisitSource;
use App\Models\Counter;
use App\Models\DisplayPairing;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/** @return array<string, string> */
function publicTicketAllowedFields(string $html): array
{
    $previousErrorMode = libxml_use_internal_errors(true);
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorMode);

    $xpath = new DOMXPath($document);
    $nodes = $xpath->query('//*[@data-ticket-allowlist]/*[@data-ticket-field]');
    $fields = [];

    foreach ($nodes ?: [] as $node) {
        if (! $node instanceof DOMElement) {
            continue;
        }

        $value = $xpath->query('./dd', $node)?->item(0);
        if ($value !== null) {
            $fields[$node->getAttribute('data-ticket-field')] = trim($value->textContent);
        }
    }

    return $fields;
}

function publicFixtureTicket(Poli $poli, int $number, TicketStatus $status, string $date, ?Counter $counter = null): QueueTicket
{
    $patient = Patient::factory()->create([
        'full_name' => 'NAMA-PRIBADI-SENTINEL',
        'birth_date' => '1991-02-03',
        'phone' => '+6281234567890',
        'nik' => '1234567890123456',
    ]);
    $visit = Visit::query()->create([
        'patient_id' => $patient->id,
        'poli_id' => $poli->id,
        'visit_date' => $date,
        'source' => VisitSource::Counter,
        'created_by' => null,
        'active_key' => null,
    ]);

    return QueueTicket::query()->create([
        'visit_id' => $visit->id,
        'poli_id' => $poli->id,
        'queue_date' => $date,
        'number' => $number,
        'code' => $poli->code.'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
        'status' => $status,
        'priority' => 0,
        'public_token' => Str::random(40),
        'call_count' => 1,
        'counter_id' => $counter?->id,
        'registered_at' => now('Asia/Jakarta')->subMinutes(30),
        'called_at' => $status === TicketStatus::Waiting ? null : now('Asia/Jakarta')->subMinutes(15),
    ]);
}

it('[FR-07/NFR-01] display JSON has its own strict field allow-list and requires a paired kiosk cookie', function (): void {
    $poli = Poli::factory()->create(['name' => 'Poli Contoh Publik']);
    $counter = Counter::factory()->create(['poli_id' => $poli->id, 'name' => 'Loket Contoh Publik']);
    $ticket = publicFixtureTicket($poli, 1, TicketStatus::Called, now('Asia/Jakarta')->toDateString(), $counter);
    $cookieValue = Str::random(64);
    DisplayPairing::query()->create([
        'pairing_token_hash' => hash('sha256', Str::random(64)),
        'pairing_expires_at' => now()->addMinutes(10),
        'paired_at' => now(),
        'display_cookie_hash' => hash('sha256', $cookieValue),
        'display_expires_at' => now()->addDays(30),
    ]);

    $this->get('/display?key='.str_repeat('a', 64))->assertNotFound();
    $this->getJson('/display/data?key='.str_repeat('a', 64))->assertNotFound();

    $response = $this->withCookie(DisplayPairing::COOKIE_NAME, $cookieValue)->withCredentials()->getJson('/display/data');
    $response->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer');
    $payload = $response->json();

    expect(array_keys($payload))->toBe(['tickets'])
        ->and(array_keys($payload['tickets'][0]))->toBe(['code', 'poli', 'counter'])
        ->and($payload['tickets'][0])->toBe(['code' => $ticket->code, 'poli' => 'Poli Contoh Publik', 'counter' => 'Loket Contoh Publik']);
    $body = $response->getContent();
    expect($body)->not->toContain('NAMA-PRIBADI-SENTINEL', '1234567890123456', '+6281234567890', '1991-02-03');

    $privateValues = ['NAMA-PRIBADI-SENTINEL', '1234567890123456', '+6281234567890', '1991-02-03'];
    $badCookie = str_repeat('x', 64);
    $displayError = $this->withCookie(DisplayPairing::COOKIE_NAME, $badCookie)->get('/display')->assertNotFound();
    $displayJsonError = $this->withCookie(DisplayPairing::COOKIE_NAME, $badCookie)->getJson('/display/data')->assertNotFound();
    foreach ($privateValues as $privateValue) {
        expect($displayError->getContent())->not->toContain($privateValue)
            ->and($displayJsonError->getContent())->not->toContain($privateValue);
    }
});

it('[FR-11/NFR-01] serves a minimal ticket and gives the same response for wrong and expired tokens', function (): void {
    $poli = Poli::factory()->create(['name' => 'Poli Contoh Tiket']);
    $today = now('Asia/Jakarta')->toDateString();
    $ahead = publicFixtureTicket($poli, 1, TicketStatus::Called, $today);
    $current = publicFixtureTicket($poli, 2, TicketStatus::Waiting, $today);
    expect(strlen($current->public_token))->toBe(40);

    $valid = $this->get(route('public.ticket', $current->public_token));
    $valid->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee($current->code)->assertSee('Poli Contoh Tiket')->assertSee('Menunggu')->assertSee('1');
    expect(publicTicketAllowedFields($valid->getContent()))->toBe([
        'code' => $current->code,
        'poli' => 'Poli Contoh Tiket',
        'status' => 'Menunggu',
        'ahead' => '1',
    ]);
    expect($valid->getContent())->not->toContain('NAMA-PRIBADI-SENTINEL', '1234567890123456', '+6281234567890', '1991-02-03', $ahead->public_token);

    $counter = Counter::factory()->create(['poli_id' => $poli->id, 'name' => 'Loket Contoh Tiket']);
    $called = publicFixtureTicket($poli, 3, TicketStatus::Called, $today, $counter);
    $serving = publicFixtureTicket($poli, 4, TicketStatus::Serving, $today, $counter);
    $calledPage = $this->get(route('public.ticket', $called->public_token))->assertOk();
    $servingPage = $this->get(route('public.ticket', $serving->public_token))->assertOk();

    expect(publicTicketAllowedFields($calledPage->getContent()))->toBe([
        'code' => $called->code,
        'poli' => 'Poli Contoh Tiket',
        'status' => 'Dipanggil',
        'ahead' => '2',
        'counter' => 'Loket Contoh Tiket',
    ])->and(publicTicketAllowedFields($servingPage->getContent()))->toBe([
        'code' => $serving->code,
        'poli' => 'Poli Contoh Tiket',
        'status' => 'Sedang dilayani',
        'ahead' => '3',
        'counter' => 'Loket Contoh Tiket',
    ]);
    expect($calledPage->getContent())->not->toContain('NAMA-PRIBADI-SENTINEL', '1234567890123456', '+6281234567890', '1991-02-03')
        ->and($servingPage->getContent())->not->toContain('NAMA-PRIBADI-SENTINEL', '1234567890123456', '+6281234567890', '1991-02-03');

    $wrong = $this->get(route('public.ticket', str_repeat('z', 40)));
    $this->travelTo(now('Asia/Jakarta')->addDay()->startOfDay());
    $expired = $this->get(route('public.ticket', $current->public_token));

    $privateValues = ['NAMA-PRIBADI-SENTINEL', '1234567890123456', '+6281234567890', '1991-02-03'];
    expect($wrong->status())->toBe(404)
        ->and($expired->status())->toBe(404)
        ->and($wrong->getContent())->toBe($expired->getContent())
        ->and($wrong->getContent())->not->toContain(...$privateValues)
        ->and($expired->getContent())->not->toContain(...$privateValues);
});

it('[FR-11] expires a ticket at midnight in Asia/Jakarta', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-16 23:59:59', 'Asia/Jakarta'));
    $poli = Poli::factory()->create();
    $ticket = publicFixtureTicket($poli, 1, TicketStatus::Waiting, '2026-12-16');
    $this->get(route('public.ticket', $ticket->public_token))->assertOk();

    $this->travelTo(CarbonImmutable::parse('2026-12-17 00:00:00', 'Asia/Jakarta'));
    $expired = $this->get(route('public.ticket', $ticket->public_token))->assertNotFound();
    expect($expired->getContent())->not->toContain('NAMA-PRIBADI-SENTINEL', '1234567890123456', '+6281234567890', '1991-02-03');
});
