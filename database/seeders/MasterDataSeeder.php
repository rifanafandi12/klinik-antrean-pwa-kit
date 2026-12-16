<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Counter;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Poli;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            $this->command?->warn('Data master contoh hanya dibuat pada lingkungan local atau testing.');

            return;
        }

        $general = Poli::query()->updateOrCreate(
            ['code' => 'UMUM'], ['name' => 'Poli Umum Contoh', 'is_active' => true, 'daily_quota' => 30],
        );
        $dental = Poli::query()->updateOrCreate(
            ['code' => 'GIGI'], ['name' => 'Poli Gigi Contoh', 'is_active' => true, 'daily_quota' => 15],
        );

        Counter::query()->updateOrCreate(
            ['poli_id' => $general->id, 'name' => 'Loket Umum Contoh'], ['is_active' => true],
        );
        Counter::query()->updateOrCreate(
            ['poli_id' => $dental->id, 'name' => 'Loket Gigi Contoh'], ['is_active' => true],
        );

        $generalDoctor = Doctor::query()->updateOrCreate(
            ['name' => 'Dokter Contoh 01'], ['is_active' => true],
        );
        $dentalDoctor = Doctor::query()->updateOrCreate(
            ['name' => 'Dokter Contoh 02'], ['is_active' => true],
        );

        DoctorSchedule::query()->updateOrCreate(
            ['doctor_id' => $generalDoctor->id, 'poli_id' => $general->id, 'day_of_week' => 1, 'start_time' => '08:00:00'],
            ['end_time' => '12:00:00', 'is_active' => true],
        );
        DoctorSchedule::query()->updateOrCreate(
            ['doctor_id' => $dentalDoctor->id, 'poli_id' => $dental->id, 'day_of_week' => 2, 'start_time' => '08:00:00'],
            ['end_time' => '12:00:00', 'is_active' => true],
        );

        foreach ([
            'service_hours' => '08:00-16:00',
            'default_daily_quota' => '30',
            'max_recall' => '3',
            'online_registration_cutoff' => '07:30',
        ] as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'is_active' => true]);
        }

        Setting::query()->firstOrCreate(
            ['key' => 'display_access_key'],
            ['value' => Str::random(64), 'is_active' => true],
        );
    }
}
