<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\DailyQueueReportRow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DailyQueueReport
{
    /** @return Collection<int, DailyQueueReportRow> */
    public function forPeriod(string $from, string $to): Collection
    {
        if ($from > $to) {
            throw new InvalidArgumentException('Tanggal awal harus sebelum atau sama dengan tanggal akhir.');
        }

        $days = (int) CarbonImmutable::parse($from, 'Asia/Jakarta')->diffInDays(CarbonImmutable::parse($to, 'Asia/Jakarta'));
        if ($days > 91) {
            throw new InvalidArgumentException('Rentang laporan maksimal 92 hari.');
        }

        return $this->query($from, $to)
            ->groupBy('qt.queue_date', 'qt.poli_id', 'p.name')
            ->orderBy('qt.queue_date')
            ->orderBy('p.name')
            ->get()
            ->map(static fn (\stdClass $row): DailyQueueReportRow => DailyQueueReportRow::fromDatabaseRow($row));
    }

    private function query(string $from, string $to): Builder
    {
        $query = DB::table('queue_tickets as qt')
            ->join('polis as p', 'p.id', '=', 'qt.poli_id')
            ->select('qt.queue_date', 'qt.poli_id', 'p.name as poli_name')
            ->selectRaw('COUNT(*) AS visit_count')
            ->selectRaw("SUM(CASE WHEN qt.status = 'done' THEN 1 ELSE 0 END) AS done_count")
            ->selectRaw("SUM(CASE WHEN qt.status = 'no_show' THEN 1 ELSE 0 END) AS no_show_count")
            ->selectRaw("SUM(CASE WHEN qt.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count")
            ->selectRaw("SUM(CASE WHEN qt.status IN ('waiting', 'called', 'serving') THEN 1 ELSE 0 END) AS unfinished_count");

        match (DB::connection()->getDriverName()) {
            'mysql' => $query->selectRaw("AVG(CASE WHEN qt.status IN ('serving', 'done') AND qt.called_at IS NOT NULL AND qt.registered_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, qt.registered_at, qt.called_at) END) AS average_wait_seconds"),
            'sqlite' => $query->selectRaw("AVG(CASE WHEN qt.status IN ('serving', 'done') AND qt.called_at IS NOT NULL AND qt.registered_at IS NOT NULL THEN (julianday(qt.called_at) - julianday(qt.registered_at)) * 86400 END) AS average_wait_seconds"),
            default => throw new InvalidArgumentException('Basis data laporan tidak didukung.'),
        };

        if (DB::connection()->getDriverName() === 'sqlite') {
            return $query->whereRaw('date(qt.queue_date) BETWEEN ? AND ?', [$from, $to]);
        }

        return $query->whereBetween('qt.queue_date', [$from, $to]);
    }
}
