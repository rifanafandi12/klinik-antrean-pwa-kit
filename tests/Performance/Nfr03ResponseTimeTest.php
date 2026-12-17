<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Livewire\Patients\PatientSearch;
use App\Livewire\Queue\QueueBoard;
use App\Livewire\Reports\DailyReports;
use App\Models\DisplayPairing;
use App\Models\User;
use App\Services\DailyQueueReport;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RuntimeException;
use Symfony\Component\HttpFoundation\Cookie;

uses(RefreshDatabase::class);

it('[NFR-03] measures patient search, queue board, public display, and report response processing', function (): void {
    config(['app.env' => 'testing']);
    $this->seed(MasterDataSeeder::class);
    expect(Artisan::call('app:benchmark-data'))->toBe(0);

    $registrar = User::factory()->create(['role' => Role::Registrar]);
    $nurse = User::factory()->create(['role' => Role::Nurse]);
    $manager = User::factory()->create(['role' => Role::Manager]);
    $pairingToken = Str::random(64);
    DisplayPairing::query()->create([
        'pairing_token_hash' => hash('sha256', $pairingToken),
        'pairing_expires_at' => now()->addMinutes(10),
    ]);
    $pairingResponse = $this->get(route('public.display.pair', ['token' => $pairingToken]));
    $cookie = $pairingResponse->getCookie(DisplayPairing::COOKIE_NAME);
    if (! $cookie instanceof Cookie) {
        throw new RuntimeException('Cookie pairing uji tidak diterbitkan.');
    }
    $cookieValue = $cookie->getValue();

    $measurements = [];
    $measure = static function (string $name, Closure $request) use (&$measurements): void {
        $request();
        $samples = [];
        for ($sample = 0; $sample < 10; $sample++) {
            $startedAt = hrtime(true);
            $request();
            $samples[] = (hrtime(true) - $startedAt) / 1_000_000;
        }

        sort($samples);
        $measurements[$name] = [
            'samples' => count($samples),
            'median_ms' => round(($samples[4] + $samples[5]) / 2, 3),
            'p90_ms' => round($samples[8], 3),
        ];
    };

    $measure('patient_search', static fn () => Livewire::actingAs($registrar)
        ->test(PatientSearch::class)
        ->set('term', 'Pasien Tolok Ukur')
        ->call('search')
        ->assertHasNoErrors());

    $measure('queue_board', static fn () => Livewire::actingAs($nurse)
        ->test(QueueBoard::class)
        ->assertSee('Antrean layanan')
        ->assertOk());

    $measure('public_display_page', fn () => $this->withCookie(DisplayPairing::COOKIE_NAME, $cookieValue)
        ->get(route('public.display'))
        ->assertOk());

    $measure('daily_report', static fn () => Livewire::actingAs($manager)
        ->test(DailyReports::class)
        ->assertSee('Laporan waktu tunggu')
        ->assertOk());

    $reportService = app(DailyQueueReport::class);
    $reportFrom = now('Asia/Jakarta')->subDays(29)->toDateString();
    $reportTo = now('Asia/Jakarta')->toDateString();
    $measure('daily_report_30_day_aggregate', static fn () => $reportService->forPeriod($reportFrom, $reportTo)->count());

    $reportQueryPlan = DB::connection()->getDriverName() === 'mysql'
        ? DB::select(
            "EXPLAIN SELECT qt.queue_date, qt.poli_id, p.name, COUNT(*), AVG(CASE WHEN qt.status IN ('serving', 'done') AND qt.called_at IS NOT NULL AND qt.registered_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, qt.registered_at, qt.called_at) END) FROM queue_tickets AS qt INNER JOIN polis AS p ON p.id = qt.poli_id WHERE qt.queue_date BETWEEN ? AND ? GROUP BY qt.queue_date, qt.poli_id, p.name ORDER BY qt.queue_date, p.name",
            [$reportFrom, $reportTo],
        )
        : [];

    expect($measurements)->toHaveCount(5);
    fwrite(STDOUT, 'NFR03_BENCHMARK='.json_encode([
        'database' => DB::connection()->getDriverName(),
        'patients' => 5000,
        'tickets' => 15000,
        'days' => 30,
        'measurements' => $measurements,
        'report_query_plan' => array_map(static fn (object $row): array => [
            'table' => $row->table,
            'type' => $row->type,
            'key' => $row->key,
            'rows' => $row->rows,
        ], $reportQueryPlan),
    ], JSON_THROW_ON_ERROR).PHP_EOL);
});
