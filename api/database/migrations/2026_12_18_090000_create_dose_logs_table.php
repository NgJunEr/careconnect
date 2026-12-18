<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dose_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('medication_id')->constrained('medications');
            // The clinic-local day and wall-clock slot the patient ticked off, e.g. 2026-12-18 and "08:00".
            $table->date('scheduled_date');
            $table->string('scheduled_time', 5);
            // The real moment, stored in UTC.
            $table->timestamp('taken_at');
            $table->timestamps();

            // One tick per medication per slot per day.
            $table->unique(['medication_id', 'scheduled_date', 'scheduled_time']);
            $table->index(['patient_id', 'scheduled_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dose_logs');
    }
};