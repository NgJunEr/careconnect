<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('practitioner_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('status')->default('proposed');
            $table->dateTime('requested_start')->nullable(); // what the patient asked for (UTC)
            $table->dateTime('start_at')->nullable();        // what staff confirmed (UTC)
            $table->text('reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};