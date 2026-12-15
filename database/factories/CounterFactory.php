<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Counter;
use App\Models\Poli;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Counter> */
class CounterFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => 'Loket Contoh '.fake()->unique()->numerify('##'), 'poli_id' => Poli::factory(), 'is_active' => true];
    }
}
