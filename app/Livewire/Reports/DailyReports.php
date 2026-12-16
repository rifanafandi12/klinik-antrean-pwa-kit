<?php

declare(strict_types=1);

namespace App\Livewire\Reports;

use App\Services\DailyQueueReport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class DailyReports extends Component
{
    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        Gate::authorize('view-reports');
        $this->from = now('Asia/Jakarta')->toDateString();
        $this->to = $this->from;
    }

    public function updateRange(): void
    {
        Gate::authorize('view-reports');
        $this->validateRange();
    }

    /** @return array{from:string,to:string} */
    private function validateRange(): array
    {
        $dates = $this->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            '*.required' => ':attribute wajib diisi.',
            '*.date_format' => 'Format :attribute tidak valid.',
            '*.after_or_equal' => 'Tanggal akhir harus setelah atau sama dengan tanggal awal.',
        ], ['from' => 'Tanggal awal', 'to' => 'Tanggal akhir']);

        if ((int) CarbonImmutable::parse($dates['from'], 'Asia/Jakarta')->diffInDays(CarbonImmutable::parse($dates['to'], 'Asia/Jakarta')) > 91) {
            throw ValidationException::withMessages(['to' => 'Rentang laporan maksimal 92 hari.']);
        }

        return $dates;
    }

    public function render(DailyQueueReport $report): mixed
    {
        Gate::authorize('view-reports');
        $rows = [];
        if ($this->from !== '' && $this->to !== '' && $this->isValidDateRange()) {
            $rows = $report->forPeriod($this->from, $this->to)->all();
        }

        return view('livewire.reports.daily-reports', ['rows' => $rows])->layout('layouts.app');
    }

    private function isValidDateRange(): bool
    {
        try {
            $this->validateRange();

            return true;
        } catch (ValidationException) {
            return false;
        }
    }
}
