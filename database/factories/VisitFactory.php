<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\VisitSource;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<Visit> */
class VisitFactory extends Factory
{
    protected $model = Visit::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $visitDate = now()->toDateString();

        return [
            'patient_id' => Patient::factory(),
            'poli_id' => Poli::factory(),
            'doctor_id' => null,
            'visit_date' => $visitDate,
            'source' => VisitSource::Counter,
            'created_by' => User::factory(),
            'cancelled_at' => null,
            'active_key' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Visit $visit): void {
            $visit->active_key = Visit::activeKeyFor(
                (int) $visit->patient_id,
                (int) $visit->poli_id,
                Carbon::parse($visit->visit_date)->toDateString(),
            );
        });
    }
}
