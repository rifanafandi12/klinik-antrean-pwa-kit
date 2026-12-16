<?php

declare(strict_types=1);

use App\Actions\Queue\AutoClosePreviousDayTickets;
use App\Enums\TicketStatus;
use App\Enums\VisitSource;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule as ConsoleSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function autoCloseTicketFixture(
    Poli $poli,
    string $date,
    int $number,
    TicketStatus $status,
    ?CarbonImmutable $calledAt = null,
): QueueTicket {
    $patient = Patient::factory()->create(['full_name' => 'Pasien Contoh Penutupan']);
    $active = in_array($status, [TicketStatus::Waiting, TicketStatus::Called, TicketStatus::Serving], true);
    $visit = Visit::query()->create([
        'patient_id' => $patient->id,
        'poli_id' => $poli->id,
        'visit_date' => $date,
        'source' => VisitSource::Counter,
        'created_by' => null,
        'cancelled_at' => $status === TicketStatus::Cancelled ? now('Asia/Jakarta') : null,
        'active_key' => $active ? Visit::activeKeyFor($patient->id, $poli->id, $date) : null,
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
        'call_count' => $calledAt === null ? 0 : 1,
        'counter_id' => null,
        'registered_at' => CarbonImmutable::parse($date.' 08:00:00', 'Asia/Jakarta'),
        'called_at' => $calledAt,
    ]);
}

it('[BR-03/BR-02] closes only previous-day unfinished tickets using call history and clears active keys', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-17 00:10:00', 'Asia/Jakarta'));
    $yesterday = now('Asia/Jakarta')->subDay()->toDateString();
    $today = now('Asia/Jakarta')->toDateString();
    $poli = Poli::factory()->create();

    $uncalledWaiting = autoCloseTicketFixture($poli, $yesterday, 1, TicketStatus::Waiting);
    $recalledWaiting = autoCloseTicketFixture($poli, $yesterday, 2, TicketStatus::Waiting, CarbonImmutable::parse($yesterday.' 09:00:00', 'Asia/Jakarta'));
    $called = autoCloseTicketFixture($poli, $yesterday, 3, TicketStatus::Called, CarbonImmutable::parse($yesterday.' 09:05:00', 'Asia/Jakarta'));
    $serving = autoCloseTicketFixture($poli, $yesterday, 4, TicketStatus::Serving, CarbonImmutable::parse($yesterday.' 09:10:00', 'Asia/Jakarta'));
    $todayWaiting = autoCloseTicketFixture($poli, $today, 1, TicketStatus::Waiting);
    $doneYesterday = autoCloseTicketFixture($poli, $yesterday, 5, TicketStatus::Done);
    $cancelledYesterday = autoCloseTicketFixture($poli, $yesterday, 6, TicketStatus::Cancelled);
    $noShowYesterday = autoCloseTicketFixture($poli, $yesterday, 7, TicketStatus::NoShow);

    $this->artisan('queue:close-previous-day')->assertSuccessful();

    expect($uncalledWaiting->fresh()->status)->toBe(TicketStatus::Cancelled)
        ->and($recalledWaiting->fresh()->status)->toBe(TicketStatus::NoShow)
        ->and($called->fresh()->status)->toBe(TicketStatus::NoShow)
        ->and($serving->fresh()->status)->toBe(TicketStatus::NoShow)
        ->and($todayWaiting->fresh()->status)->toBe(TicketStatus::Waiting)
        ->and($doneYesterday->fresh()->status)->toBe(TicketStatus::Done)
        ->and($cancelledYesterday->fresh()->status)->toBe(TicketStatus::Cancelled)
        ->and($noShowYesterday->fresh()->status)->toBe(TicketStatus::NoShow);

    foreach ([$uncalledWaiting, $recalledWaiting, $called, $serving] as $closedTicket) {
        expect($closedTicket->visit->fresh()->active_key)->toBeNull();
    }

    expect($uncalledWaiting->visit->fresh()->cancelled_at)->not->toBeNull()
        ->and($recalledWaiting->visit->fresh()->cancelled_at)->toBeNull()
        ->and(AuditLog::query()->where('action', 'ticket.auto_closed')->count())->toBe(4)
        ->and(AuditLog::query()->where('action', 'ticket.status_changed')->count())->toBe(4);

    expect(app(AutoClosePreviousDayTickets::class)())->toBe(0);

    foreach (AuditLog::query()->get() as $entry) {
        expect($entry->toJson())->not->toContain('Pasien Contoh Penutupan');
    }

    $this->artisan('queue:close-previous-day')->assertSuccessful();
    expect(AuditLog::query()->where('action', 'ticket.auto_closed')->count())->toBe(4);
});

it('[BR-03] registers previous-day ticket closure in the Laravel scheduler', function (): void {
    $event = collect(app(ConsoleSchedule::class)->events())
        ->first(fn ($scheduled): bool => str_contains((string) $scheduled->command, 'queue:close-previous-day'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('10 0 * * *')
        ->and($event->timezone)->toBe('Asia/Jakarta');

    $this->artisan('schedule:list', ['--json' => true])
        ->expectsOutputToContain('queue:close-previous-day')
        ->expectsOutputToContain('10 0 * * *')
        ->assertSuccessful();
});
