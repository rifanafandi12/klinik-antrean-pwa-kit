<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('key', 'display_access_key')->delete();
    }

    public function down(): void
    {
        DB::table('settings')->insertOrIgnore([
            'key' => 'display_access_key',
            'value' => Str::random(64),
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
