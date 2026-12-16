<?php

declare(strict_types=1);

use App\Actions\Queue\CallTicket;
use App\Actions\Queue\CancelTicket;
use App\Actions\Queue\FinishTicket;
use App\Actions\Queue\RecallTicket;
use App\Actions\Queue\RestoreNoShow;
use App\Actions\Queue\StartServing;
use App\Actions\Visits\RegisterVisit;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Exceptions\ActiveVisitAlreadyExistsException;
use App\Livewire\Queue\QueueBoard;
use App\Models\AuditLog;
use App\Models\Counter;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function registerQueueVisit(User $registrar, Patient $patient, Poli $poli, ?string $date = null): Visit
{
    return app(RegisterVisit::class)(
        (int) $patient->getKey(),
        (int) $poli->getKey(),
        null,
        $date ?? now('Asia/Jakarta')->toDateString(),
        true,
        $registrar,
    );
}

it('[BR-01/BR-04] issues consecutive daily tickets and records queue dates as WIB calendar dates', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $poli = Poli::factory()->create();
    $first = registerQueueVisit($registrar, Patient::factory()->create(), $poli);
    $second = registerQueueVisit($registrar, Patient::factory()->create(), $poli);

    expect($first->ticket->number)->toBe(1)
        ->and($second->ticket->number)->toBe(2)
        ->and($first->ticket->queue_date->toDateString())->toBe(now('Asia/Jakarta')->toDateString())
        ->and($first->ticket->registered_at)->not->toBeNull()
        ->and(QueueTicket::query()->where('public_token', $first->ticket->public_token)->exists())->toBeTrue();
});

it('[BR-01] resets the sequence when the local Asia/Jakarta date changes at midnight', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $poli = Poli::factory()->create();
    $this->travelTo(CarbonImmutable::parse('2026-12-16 23:50:00', 'Asia/Jakarta'));

    $beforeMidnight = registerQueueVisit($registrar, Patient::factory()->create(), $poli);

    $this->travelTo(CarbonImmutable::parse('2026-12-17 00:10:00', 'Asia/Jakarta'));
    $afterMidnight = registerQueueVisit($registrar, Patient::factory()->create(), $poli);

    expect($beforeMidnight->ticket->queue_date->toDateString())->toBe('2026-12-16')
        ->and($beforeMidnight->ticket->number)->toBe(1)
        ->and($afterMidnight->ticket->queue_date->toDateString())->toBe('2026-12-17')
        ->and($afterMidnight->ticket->number)->toBe(1);
});

it('[BR-03/BR-04] records the call lifecycle and preserves the first call timestamp', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $nurse = User::factory()->create(['role' => Role::Nurse]);
    $poli = Poli::factory()->create();
    $counter = Counter::factory()->create(['poli_id' => $poli->id]);
    $visit = registerQueueVisit($registrar, Patient::factory()->create(), $poli);
    $ticket = $visit->ticket()->firstOrFail();

    app(CallTicket::class)($ticket, $counter->id, $nurse);
    $firstCallAt = $ticket->fresh()->called_at;
    app(StartServing::class)($ticket->fresh(), $nurse);
    $serving = $ticket->fresh();
    app(FinishTicket::class)($serving, $nurse);

    expect($ticket->fresh()->status)->toBe(TicketStatus::Done)
        ->and($ticket->fresh()->call_count)->toBe(1)
        ->and($ticket->fresh()->called_at)->toEqual($firstCallAt)
        ->and($ticket->fresh()->served_at)->not->toBeNull()
        ->and($ticket->fresh()->finished_at)->not->toBeNull()
        ->and($visit->fresh()->active_key)->toBeNull()
        ->and(AuditLog::query()->where('action', 'ticket.called')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'ticket.status_changed')->count())->toBe(3);
});

it('[BR-02/BR-03] marks the third recall as no-show and only restores when no active visit exists', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $nurse = User::factory()->create(['role' => Role::Nurse]);
    $patient = Patient::factory()->create();
    $poli = Poli::factory()->create();
    $counter = Counter::factory()->create(['poli_id' => $poli->id]);
    $visit = registerQueueVisit($registrar, $patient, $poli);
    $ticket = $visit->ticket()->firstOrFail();

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        app(CallTicket::class)($ticket->fresh(), $counter->id, $nurse);
        app(RecallTicket::class)($ticket->fresh(), $nurse);

        if ($attempt < 3) {
            expect($ticket->fresh()->status)->toBe(TicketStatus::Waiting);
        }
    }

    expect($ticket->fresh()->status)->toBe(TicketStatus::NoShow)
        ->and($ticket->fresh()->called_at)->not->toBeNull()
        ->and($visit->fresh()->active_key)->toBeNull()
        ->and($visit->fresh()->cancelled_at)->toBeNull();

    registerQueueVisit($registrar, $patient, $poli);
    expect(fn () => app(RestoreNoShow::class)($ticket->fresh(), $registrar))
        ->toThrow(ActiveVisitAlreadyExistsException::class);

    $activeVisit = Visit::query()->where('active_key', Visit::activeKeyFor($patient->id, $poli->id, now('Asia/Jakarta')->toDateString()))->firstOrFail();
    app(CancelTicket::class)($activeVisit->ticket()->firstOrFail(), $registrar);
    app(RestoreNoShow::class)($ticket->fresh(), $registrar);

    expect($ticket->fresh()->status)->toBe(TicketStatus::Waiting)
        ->and($ticket->fresh()->call_count)->toBe(0)
        ->and($visit->fresh()->active_key)->toBe(Visit::activeKeyFor($patient->id, $poli->id, now('Asia/Jakarta')->toDateString()));
});

it('[FR-12] uses the active max_recall setting when deciding no-show', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $nurse = User::factory()->create(['role' => Role::Nurse]);
    $poli = Poli::factory()->create();
    $counter = Counter::factory()->create(['poli_id' => $poli->id]);
    $ticket = registerQueueVisit($registrar, Patient::factory()->create(), $poli)->ticket()->firstOrFail();
    Setting::factory()->create(['key' => 'max_recall', 'value' => '2', 'is_active' => true]);

    app(CallTicket::class)($ticket, $counter->id, $nurse);
    app(RecallTicket::class)($ticket->fresh(), $nurse);
    expect($ticket->fresh()->status)->toBe(TicketStatus::Waiting);
    app(CallTicket::class)($ticket->fresh(), $counter->id, $nurse);
    app(RecallTicket::class)($ticket->fresh(), $nurse);

    expect($ticket->fresh()->status)->toBe(TicketStatus::NoShow);
});

it('[NFR-01] denies queue actions to disallowed roles', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $nurse = User::factory()->create(['role' => Role::Nurse]);
    $manager = User::factory()->create(['role' => Role::Manager]);
    $patient = Patient::factory()->create();
    $poli = Poli::factory()->create();
    $counter = Counter::factory()->create(['poli_id' => $poli->id]);
    $ticket = registerQueueVisit($registrar, $patient, $poli)->ticket()->firstOrFail();

    expect(fn () => app(CallTicket::class)($ticket, $counter->id, $registrar))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(CancelTicket::class)($ticket, $nurse))->toThrow(AuthorizationException::class)
        ->and(fn () => app(CallTicket::class)($ticket, $counter->id, $manager))->toThrow(AuthorizationException::class)
        ->and(fn () => app(CancelTicket::class)($ticket, $manager))->toThrow(AuthorizationException::class);
});

it('[NFR-01] shows only minimum queue data and exposes only role-appropriate board actions', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $nurse = User::factory()->create(['role' => Role::Nurse]);
    $patient = Patient::factory()->create(['full_name' => 'Nama Pribadi Tidak Ditampilkan']);
    $poli = Poli::factory()->create();
    Counter::factory()->create(['poli_id' => $poli->id]);
    $ticket = registerQueueVisit($registrar, $patient, $poli)->ticket()->firstOrFail();
    expect(QueueTicket::query()->where('poli_id', $poli->id)->whereDate('queue_date', now('Asia/Jakarta')->toDateString())->exists())->toBeTrue();

    Livewire::actingAs($nurse)->test(QueueBoard::class)
        ->assertSet('queueDate', now('Asia/Jakarta')->toDateString())
        ->assertSet('poliId', $poli->id)
        ->assertSee($ticket->code)
        ->assertSee('Panggil')
        ->assertDontSee('Batalkan')
        ->assertDontSee('Nama Pribadi Tidak Ditampilkan')
        ->assertDontSee($ticket->public_token);

    Livewire::actingAs($registrar)->test(QueueBoard::class)
        ->assertSee('Batalkan')
        ->assertDontSee('Panggil');
});

it('[NFR-01] requires an authenticated queue role and denies manager access', function (): void {
    $this->get(route('queue.index'))->assertRedirect(route('login'));

    $manager = User::factory()->create(['role' => Role::Manager]);
    $this->actingAs($manager)->get(route('queue.index'))->assertForbidden();

    $nurse = User::factory()->create(['role' => Role::Nurse]);
    $this->actingAs($nurse)->get(route('queue.index'))->assertOk();
});

it('[NFR-01] records ticket events without patient values or public tokens in audit metadata', function (): void {
    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $nurse = User::factory()->create(['role' => Role::Nurse]);
    $patient = Patient::factory()->create([
        'full_name' => 'Nama Pribadi Tidak Ditulis di Log',
        'phone' => '+6281234567890',
        'nik' => '1234567890123456',
    ]);
    $poli = Poli::factory()->create();
    $counter = Counter::factory()->create(['poli_id' => $poli->id]);
    $ticket = registerQueueVisit($registrar, $patient, $poli)->ticket()->firstOrFail();
    app(CallTicket::class)($ticket, $counter->id, $nurse);

    $logs = AuditLog::query()->get();
    expect($logs->pluck('action'))->toContain('ticket.issued', 'ticket.called', 'ticket.status_changed');

    foreach ($logs as $log) {
        expect($log->toJson())
            ->not->toContain('Nama Pribadi Tidak Ditulis di Log', '+6281234567890', '1234567890123456', $ticket->public_token);
    }
});
