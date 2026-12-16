<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DailyQueueReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCsvController extends Controller
{
    public function __invoke(Request $request, DailyQueueReport $report, AuditLogger $auditLogger): StreamedResponse
    {
        Gate::authorize('view-reports');
        $dates = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'from.required' => 'Tanggal awal wajib diisi.',
            'to.required' => 'Tanggal akhir wajib diisi.',
            'to.after_or_equal' => 'Tanggal akhir harus setelah atau sama dengan tanggal awal.',
        ]);
        if ((int) CarbonImmutable::parse($dates['from'], 'Asia/Jakarta')->diffInDays(CarbonImmutable::parse($dates['to'], 'Asia/Jakarta')) > 91) {
            throw ValidationException::withMessages(['to' => 'Rentang laporan maksimal 92 hari.']);
        }

        $rows = $report->forPeriod($dates['from'], $dates['to']);
        $actor = $request->user();
        $auditLogger->record('report.exported', $actor instanceof User ? $actor : null, null, ['report_period']);

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                return;
            }

            fputcsv($stream, ['Tanggal', 'Nama poli', 'Jumlah kunjungan', 'Selesai', 'Rata-rata waktu tunggu (menit)', 'Tingkat tidak hadir (%)', 'Jumlah tidak hadir', 'Jumlah dibatalkan', 'Belum selesai']);
            foreach ($rows as $row) {
                $visitCount = $row->visitCount;
                $noShowCount = $row->noShowCount;
                fputcsv($stream, array_map($this->safeCell(...), [
                    $row->date.($row->isProvisional() ? ' (sementara)' : ''),
                    $row->poliName,
                    (string) $visitCount,
                    (string) $row->doneCount,
                    $row->averageWaitSeconds === null ? '' : (string) round($row->averageWaitSeconds / 60, 1),
                    $row->noShowRate() === null ? 'Tidak tersedia' : (string) round($row->noShowRate(), 1),
                    (string) $noShowCount,
                    (string) $row->cancelledCount,
                    (string) $row->unfinishedCount,
                ]));
            }
            fclose($stream);
        }, 'laporan-antrean-'.$dates['from'].'-'.$dates['to'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function safeCell(string $value): string
    {
        return preg_match('/^\s*[=+@-]/u', $value) === 1 ? "'".$value : $value;
    }
}
