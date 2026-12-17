<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Patients\ImportPatientsFromCsv;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Console\Command\Command as CommandStatus;
use Throwable;

class ImportPatientsCsv extends Command
{
    protected $signature = 'patients:import-csv {file : Lokasi berkas CSV pasien} {--dry-run : Periksa tanpa menyimpan data} {--chunk=500 : Jumlah baris yang diproses per potongan} {--i-understand-production : Konfirmasi eksplisit impor pada produksi}';

    protected $description = 'Impor pasien dari CSV tanpa menampilkan nilai data pribadi';

    public function handle(ImportPatientsFromCsv $importer): int
    {
        if (config('app.env') === 'production' && ! $this->option('i-understand-production')) {
            $this->error('Impor produksi ditolak. Ulangi hanya jika sudah disetujui dengan --i-understand-production.');

            return CommandStatus::FAILURE;
        }

        $chunkSize = filter_var($this->option('chunk'), FILTER_VALIDATE_INT);
        if (! is_int($chunkSize) || $chunkSize < 1 || $chunkSize > 2000) {
            $this->error('Ukuran potongan harus berupa angka antara 1 dan 2000.');

            return CommandStatus::FAILURE;
        }

        try {
            $result = $importer->import(
                (string) $this->argument('file'),
                (bool) $this->option('dry-run'),
                $chunkSize,
                function (int $row, string $reason): void {
                    $this->line("Baris {$row}: {$reason}");
                },
            );
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return CommandStatus::FAILURE;
        } catch (Throwable) {
            $this->error('Impor gagal. Periksa konfigurasi dan struktur CSV tanpa membagikan isi berkas.');

            return CommandStatus::FAILURE;
        }

        $this->info(sprintf(
            'Baris diperiksa: %d; siap diimpor: %d; berhasil diimpor: %d; duplikat dilewati: %d; gagal: %d.',
            $result['read'],
            $result['eligible'],
            $result['created'],
            $result['duplicates'],
            $result['failed'],
        ));

        if ($this->option('dry-run')) {
            $this->comment('Mode dry-run aktif; basis data dan audit tidak diubah.');
        }

        $this->warn('Setelah hasil impor diverifikasi, hapus berkas CSV asli dari perangkat dan penyimpanan sementara sesuai prosedur yang berlaku.');

        return $result['failed'] > 0 ? CommandStatus::FAILURE : CommandStatus::SUCCESS;
    }
}
