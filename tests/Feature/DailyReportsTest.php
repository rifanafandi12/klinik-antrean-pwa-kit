<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Enums\VisitSource;
use App\Livewire\Reports\DailyReports;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\User;
use App\Models\Visit;
use App\Services\DailyQueueReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function reportTicket(Poli $poli, int $number, TicketStatus $status, int $waitMinutes, string $date): QueueTicket
{
    $patient = Patient::factory()->create([
        'full_name' => 'DATA-PRIBADI-REPORT-SENTINEL',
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
        'registered_at' => CarbonImmutable::parse($date.' 08:00:00', 'Asia/Jakarta'),
        'called_at' => CarbonImmutable::parse($date.' 08:00:00', 'Asia/Jakarta')->addMinutes($waitMinutes),
    ]);
}

it('[FR-08] aggregates daily counts and wait averages without no-show or cancelled tickets', function (): void {
    $date = now('Asia/Jakarta')->toDateString();
    $poli = Poli::factory()->create(['name' => 'Poli Contoh Laporan']);
    reportTicket($poli, 1, TicketStatus::Done, 15, $date);
    reportTicket($poli, 2, TicketStatus::Serving, 30, $date);
    reportTicket($poli, 3, TicketStatus::NoShow, 90, $date);
    reportTicket($poli, 4, TicketStatus::Cancelled, 120, $date);

    $row = app(DailyQueueReport::class)->forPeriod($date, $date)->sole();
    expect($row->visitCount)->toBe(4)
        ->and($row->noShowCount)->toBe(1)
        ->and($row->cancelledCount)->toBe(1)
        ->and($row->averageWaitSeconds)->toBeGreaterThanOrEqual(1349)
        ->and($row->averageWaitSeconds)->toBeLessThanOrEqual(1351)
        ->and(json_encode($row))->not->toContain('DATA-PRIBADI-REPORT-SENTINEL', '1234567890123456', '+6281234567890');

    $manager = User::factory()->create(['role' => Role::Manager]);
    Livewire::actingAs($manager)->test(DailyReports::class)->assertSee('33,3%');
});

it('[FR-08/NFR-01] permits reports to admin and manager only', function (): void {
    $this->get('/laporan')->assertRedirect(route('login'));
    foreach ([Role::Admin, Role::Manager] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get('/laporan')->assertOk();
    }
    foreach ([Role::Registrar, Role::Nurse] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get('/laporan')->assertForbidden();
    }
});

it('[FR-08] exports aggregated CSV with formula-leading values neutralized and records the export', function (): void {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $date = now('Asia/Jakarta')->toDateString();
    $poli = Poli::factory()->create(['name' => '=SUM(1,1)']);
    reportTicket($poli, 1, TicketStatus::Done, 15, $date);
    reportTicket($poli, 2, TicketStatus::NoShow, 90, $date);
    reportTicket($poli, 3, TicketStatus::Cancelled, 120, $date);

    $response = $this->actingAs($admin)->get(route('reports.export', ['from' => $date, 'to' => $date]));
    $response->assertOk()->assertDownload('laporan-antrean-'.$date.'-'.$date.'.csv');
    $csv = $response->streamedContent();
    $rows = array_map('str_getcsv', preg_split('/\r?\n/', trim($csv)) ?: []);

    expect($rows[1][1])->toBe("'=SUM(1,1)")
        ->and($rows[1][4])->toBe('50')
        ->and($csv)->not->toContain('DATA-PRIBADI-REPORT-SENTINEL', '1234567890123456', '+6281234567890')
        ->and(AuditLog::query()->where('action', 'report.exported')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'report.exported')->sole()->metadata)->toBe(['fields' => ['report_period']]);
});

it('[FR-08] refuses report ranges longer than 92 days', function (): void {
    expect(fn () => app(DailyQueueReport::class)->forPeriod('2026-01-01', '2026-04-03'))
        ->toThrow(InvalidArgumentException::class, 'Rentang laporan maksimal 92 hari.');
});
