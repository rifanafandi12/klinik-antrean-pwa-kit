<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Benchmark\GenerateSyntheticBenchmarkData as GenerateBenchmarkData;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Command\Command as CommandStatus;
use Throwable;

class GenerateSyntheticBenchmarkData extends Command
{
    protected $signature = 'app:benchmark-data {--patients=5000 : Jumlah pasien fiktif} {--tickets-per-day=500 : Jumlah tiket per hari} {--days=30 : Jumlah hari data}';

    protected $description = 'Buat data pasien dan antrean fiktif untuk uji kinerja lokal';

    public function handle(GenerateBenchmarkData $generator): int
    {
        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            $this->error('Data benchmark hanya dapat dibuat saat APP_ENV=local atau testing.');

            return CommandStatus::FAILURE;
        }

        $patientCount = filter_var($this->option('patients'), FILTER_VALIDATE_INT);
        $ticketsPerDay = filter_var($this->option('tickets-per-day'), FILTER_VALIDATE_INT);
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT);

        if (! is_int($patientCount) || ! is_int($ticketsPerDay) || ! is_int($days)) {
            $this->error('Jumlah pasien, tiket, dan hari harus berupa bilangan bulat.');

            return CommandStatus::FAILURE;
        }

        try {
            $result = $generator->generate($patientCount, $ticketsPerDay, $days);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->error($exception->getMessage());

            return CommandStatus::FAILURE;
        } catch (Throwable) {
            $this->error('Data benchmark tidak dapat dibuat. Periksa master data dan konfigurasi basis data.');

            return CommandStatus::FAILURE;
        }

        $this->info(sprintf(
            'Data fiktif tersedia: pasien baru %d (total %d), tiket baru %d (total benchmark %d) untuk %d hari.',
            $result['patients_added'],
            $result['patients_total'],
            $result['tickets_added'],
            $result['tickets_total'],
            $result['days'],
        ));
        $this->comment('Perintah idempoten untuk parameter dan rentang tanggal yang sama; tidak menghapus data yang sudah ada.');

        return CommandStatus::SUCCESS;
    }
}
