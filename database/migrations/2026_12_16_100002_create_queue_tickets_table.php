<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('visit_id')->unique()->constrained('visits')->restrictOnDelete();
            $table->foreignId('poli_id')->constrained('polis')->restrictOnDelete();
            $table->date('queue_date');
            $table->unsignedInteger('number');
            $table->string('code', 20);
            $table->string('status', 15)->default('waiting');
            $table->unsignedTinyInteger('priority')->default(0);
            $table->char('public_token', 40)->unique();
            $table->unsignedTinyInteger('call_count')->default(0);
            $table->foreignId('counter_id')->nullable()->constrained('counters')->restrictOnDelete();
            $table->timestamp('registered_at')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->unique(['poli_id', 'queue_date', 'number'], 'queue_ticket_number_unique');
            $table->index(['queue_date', 'poli_id', 'status'], 'queue_ticket_board_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_tickets');
    }
};
