<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Visits\RegisterVisit;
use App\Exceptions\ActiveVisitAlreadyExistsException;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Seeder;

class QueueDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            $this->command?->warn('Pasien dan antrean demo hanya dibuat pada lingkungan local atau testing.');

            return;
        }

        $admin = User::query()->where('email', 'admin@example.test')->first();
        $poli = Poli::query()->where('code', 'UMUM')->first();

        if ($admin === null || $poli === null) {
            return;
        }

        foreach ([1, 2, 3] as $number) {
            $patient = Patient::withTrashed()->firstOrCreate(
                ['patient_number' => sprintf('P-QUEUEDEMO%09d', $number)],
                [
                    'full_name' => sprintf('Pasien Contoh %02d', $number),
                    'birth_date' => '2000-01-01',
                    'sex' => null,
                    'consent_at' => now('Asia/Jakarta'),
                ],
            );

            if ($patient->trashed()) {
                $patient->restore();
            }

            if (Visit::query()->where('patient_id', $patient->getKey())->where('poli_id', $poli->getKey())->exists()) {
                continue;
            }

            try {
                app(RegisterVisit::class)(
                    (int) $patient->getKey(),
                    (int) $poli->getKey(),
                    null,
                    now('Asia/Jakarta')->toDateString(),
                    true,
                    $admin,
                );
            } catch (ActiveVisitAlreadyExistsException) {
                // Kunjungan aktif yang sudah ada tetap menjadi data demo pada pemanggilan berikutnya.
            }
        }
    }
}
