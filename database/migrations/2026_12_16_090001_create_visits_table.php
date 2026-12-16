<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('poli_id')->constrained('polis')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('doctors')->restrictOnDelete();
            $table->date('visit_date');
            $table->string('source', 10);
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->char('active_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->index(['visit_date', 'poli_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
