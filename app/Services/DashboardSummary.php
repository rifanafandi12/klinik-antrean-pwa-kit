<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DashboardSummaryData;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class DashboardSummary
{
    public function __construct(private readonly DailyQueueReport $dailyQueueReport) {}

    public function for(User $user): DashboardSummaryData
    {
        $today = now('Asia/Jakarta')->toDateString();
        $counts = $this->whereLocalDate(DB::table('queue_tickets'), 'queue_date', $today)
            ->selectRaw('COUNT(*) AS visit_count')
            ->selectRaw("SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) AS waiting_count")
            ->selectRaw("SUM(CASE WHEN status = 'called' THEN 1 ELSE 0 END) AS called_count")
            ->selectRaw("SUM(CASE WHEN status = 'serving' THEN 1 ELSE 0 END) AS serving_count")
            ->selectRaw("SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done_count")
            ->selectRaw("SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) AS no_show_count")
            ->selectRaw("SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count")
            ->first();

        $waiting = $this->countValue($counts, 'waiting_count');
        $called = $this->countValue($counts, 'called_count');
        $serving = $this->countValue($counts, 'serving_count');
        $done = $this->countValue($counts, 'done_count');
        $noShow = $this->countValue($counts, 'no_show_count');
        $cancelled = $this->countValue($counts, 'cancelled_count');
        $denominator = $done + $noShow;
        $canViewReports = Gate::forUser($user)->allows('view-reports');
        $canManagePatients = Gate::forUser($user)->allows('manage-patients');
        $week = $canViewReports ? $this->week($today) : [];

        return new DashboardSummaryData(
            dateLabel: $this->parseDate($today)->settings(['locale' => 'id'])->translatedFormat('l, d F Y'),
            visitCount: $this->countValue($counts, 'visit_count'),
            waitingCount: $waiting,
            calledCount: $called,
            servingCount: $serving,
            doneCount: $done,
            noShowCount: $noShow,
            cancelledCount: $cancelled,
            unfinishedCount: $waiting + $called + $serving,
            noShowRate: $canViewReports
                ? ($denominator === 0 ? null : number_format($noShow * 100 / $denominator, 1, ',', '.').' %')
                : null,
            averageWaitMinutes: $canViewReports ? $this->averageWaitMinutes($today) : null,
            unverifiedOnlineCount: $canManagePatients ? $this->unverifiedOnlineCount($today) : 0,
            queueByPoli: $this->queueByPoli($today),
            week: $week,
            weekMax: $canViewReports ? max(1, ...array_column($week, 'count')) : 0,
            recentActivity: Gate::forUser($user)->allows('review-audit-logs') ? $this->recentActivity() : [],
            clinicName: $this->clinicName(),
        );
    }

    /** @return list<array{name: string, waiting: int, called: int, serving: int}> */
    private function queueByPoli(string $today): array
    {
        return array_values(DB::table('polis as p')
            ->leftJoin('queue_tickets as qt', function (JoinClause $join) use ($today): void {
                $join->on('qt.poli_id', '=', 'p.id');
                if (DB::connection()->getDriverName() === 'sqlite') {
                    $join->whereRaw('date(qt.queue_date) = ?', [$today]);
                } else {
                    $join->where('qt.queue_date', '=', $today);
                }
            })
            ->where('p.is_active', true)
            ->groupBy('p.id', 'p.name')
            ->orderBy('p.name')
            ->select('p.name')
            ->selectRaw("SUM(CASE WHEN qt.status = 'waiting' THEN 1 ELSE 0 END) AS waiting_count")
            ->selectRaw("SUM(CASE WHEN qt.status = 'called' THEN 1 ELSE 0 END) AS called_count")
            ->selectRaw("SUM(CASE WHEN qt.status = 'serving' THEN 1 ELSE 0 END) AS serving_count")
            ->get()
            ->map(fn (object $row): array => [
                'name' => (string) $row->name,
                'waiting' => (int) $row->waiting_count,
                'called' => (int) $row->called_count,
                'serving' => (int) $row->serving_count,
            ])
            ->values()
            ->all());
    }

    /** @return list<array{date: string, label: string, count: int}> */
    private function week(string $today): array
    {
        $lastDay = $this->parseDate($today);
        $firstDay = $lastDay->subDays(6);
        $countsByDate = $this->dailyQueueReport
            ->forPeriod($firstDay->toDateString(), $today)
            ->groupBy('date')
            ->map(static fn ($rows): int => $rows->sum('visitCount'));

        $week = [];
        for ($day = $firstDay; $day <= $lastDay; $day = $day->addDay()) {
            $date = $day->toDateString();
            $week[] = [
                'date' => $date,
                'label' => $day->settings(['locale' => 'id'])->translatedFormat('D'),
                'count' => (int) ($countsByDate->get($date, 0)),
            ];
        }

        return $week;
    }

    private function averageWaitMinutes(string $today): ?float
    {
        $query = $this->whereLocalDate(DB::table('queue_tickets'), 'queue_date', $today);

        match (DB::connection()->getDriverName()) {
            'mysql' => $query->selectRaw("AVG(CASE WHEN status IN ('serving', 'done') AND called_at IS NOT NULL AND registered_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, registered_at, called_at) END) AS average_wait_seconds"),
            'sqlite' => $query->selectRaw("AVG(CASE WHEN status IN ('serving', 'done') AND called_at IS NOT NULL AND registered_at IS NOT NULL THEN (julianday(called_at) - julianday(registered_at)) * 86400 END) AS average_wait_seconds"),
            default => throw new InvalidArgumentException('Basis data ringkasan dashboard tidak didukung.'),
        };

        $row = $query->first();
        $seconds = is_object($row) ? ($row->average_wait_seconds ?? null) : null;

        return is_numeric($seconds) ? round((float) $seconds / 60, 1) : null;
    }

    private function unverifiedOnlineCount(string $today): int
    {
        $query = DB::table('visits as v')
            ->join('patients as p', 'p.id', '=', 'v.patient_id')
            ->where('v.source', 'online')
            ->whereNull('v.cancelled_at')
            ->whereNull('p.verified_at')
            ->whereNull('p.deleted_at');

        return $this->whereLocalDate($query, 'v.visit_date', $today)->count();
    }

    /** @return list<array{action: string, createdAt: string}> */
    private function recentActivity(): array
    {
        return array_values(DB::table('audit_logs')
            ->select(['action', 'created_at'])
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => [
                'action' => $this->actionLabel((string) $row->action),
                'createdAt' => $this->parseDate((string) $row->created_at)->timezone('Asia/Jakarta')->settings(['locale' => 'id'])->translatedFormat('d M, H:i'),
            ])
            ->all());
    }

    private function actionLabel(string $action): string
    {
        return match ($action) {
            'auth.login' => 'Petugas masuk',
            'auth.logout' => 'Petugas keluar',
            'auth.failed' => 'Percobaan masuk gagal',
            'user.created' => 'Pengguna dibuat',
            'user.updated' => 'Pengguna diperbarui',
            'user.role_changed' => 'Peran pengguna diubah',
            'user.deactivated' => 'Akun pengguna dinonaktifkan',
            'settings.changed' => 'Pengaturan diubah',
            'patient.created' => 'Data pasien dibuat',
            'patient.updated' => 'Data pasien diperbarui',
            'patient.viewed' => 'Detail pasien dibuka',
            'patient.searched' => 'Pencarian pasien dilakukan',
            'patient.deleted' => 'Data pasien dihapus lunak',
            'patient.imported' => 'Data pasien diimpor',
            'patient.merged' => 'Data pasien digabung',
            'patient.verified' => 'Identitas pasien diverifikasi',
            'visit.created' => 'Kunjungan dibuat',
            'ticket.issued' => 'Nomor antrean diterbitkan',
            'ticket.called' => 'Nomor antrean dipanggil',
            'ticket.status_changed' => 'Status antrean diperbarui',
            'ticket.auto_closed' => 'Tiket lama ditutup otomatis',
            'report.exported' => 'Laporan diekspor',
            'display.pairing_created' => 'Layar antrean dipasangkan',
            'display.pairings_revoked' => 'Pasangan layar dicabut',
            default => 'Aktivitas lain',
        };
    }

    private function clinicName(): ?string
    {
        $name = DB::table('settings')->where('key', 'clinic_name')->where('is_active', true)->value('value');

        return is_string($name) && trim($name) !== '' ? trim($name) : null;
    }

    private function countValue(?object $row, string $key): int
    {
        if ($row === null) {
            return 0;
        }

        $value = $row->{$key} ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }

    private function parseDate(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, 'Asia/Jakarta');
    }

    private function whereLocalDate(Builder $query, string $column, string $date): Builder
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => $query->whereRaw(match ($column) {
                'queue_date' => 'date(queue_date) = ?',
                'v.visit_date' => 'date(v.visit_date) = ?',
                default => throw new InvalidArgumentException('Kolom tanggal ringkasan tidak didukung.'),
            }, [$date]),
            'mysql' => $query->where($column, $date),
            default => throw new InvalidArgumentException('Basis data ringkasan dashboard tidak didukung.'),
        };
    }
}
