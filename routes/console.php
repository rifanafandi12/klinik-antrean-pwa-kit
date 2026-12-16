<?php

declare(strict_types=1);

use App\Actions\Queue\AutoClosePreviousDayTickets;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('queue:close-previous-day', function (AutoClosePreviousDayTickets $closeTickets): void {
    $closedCount = $closeTickets();
    $this->info("Jumlah tiket antrean yang ditutup: {$closedCount}.");
})->purpose('Menutup tiket antrean belum final dari hari layanan sebelumnya');

Schedule::command('queue:close-previous-day')
    ->dailyAt('00:10')
    ->timezone('Asia/Jakarta');
