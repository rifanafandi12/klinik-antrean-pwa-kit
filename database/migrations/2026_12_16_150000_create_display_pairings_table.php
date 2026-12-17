<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('display_pairings', function (Blueprint $table): void {
            $table->id();
            $table->char('pairing_token_hash', 64)->unique();
            $table->timestamp('pairing_expires_at');
            $table->timestamp('paired_at')->nullable();
            $table->char('display_cookie_hash', 64)->nullable()->unique();
            $table->timestamp('display_expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['revoked_at', 'display_expires_at'], 'display_pairings_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('display_pairings');
    }
};
