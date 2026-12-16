<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Patient> */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'patient_number' => 'P-'.Str::upper(Str::random(18)),
            'full_name' => 'Pasien Contoh',
            'birth_date' => '2000-01-01',
            'sex' => null,
            'phone' => null,
            'phone_hash' => null,
            'nik' => null,
            'nik_hash' => null,
            'consent_at' => null,
        ];
    }
}
