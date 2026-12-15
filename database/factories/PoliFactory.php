<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Poli;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Poli> */
class PoliFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['code' => fake()->unique()->lexify('TST???'), 'name' => 'Poli Contoh', 'is_active' => true, 'daily_quota' => null];
    }
}
