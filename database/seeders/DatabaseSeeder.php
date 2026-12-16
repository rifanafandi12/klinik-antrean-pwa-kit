<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            $this->command?->warn('Seeder contoh hanya dijalankan pada lingkungan local atau testing.');

            return;
        }

        $this->call([MasterDataSeeder::class, UserSeeder::class, QueueDemoSeeder::class]);
    }
}
