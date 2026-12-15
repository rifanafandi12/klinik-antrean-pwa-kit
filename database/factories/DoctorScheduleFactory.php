<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Poli;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DoctorSchedule> */
class DoctorScheduleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(), 'poli_id' => Poli::factory(), 'day_of_week' => 1,
            'start_time' => '08:00', 'end_time' => '12:00', 'is_active' => true,
        ];
    }
}
