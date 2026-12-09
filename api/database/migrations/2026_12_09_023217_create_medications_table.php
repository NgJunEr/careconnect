<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('prescriber_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('name');
            $table->text('dosage_text');
            // Wall-clock times such as "08:00", not moments, so they are not converted to UTC.
            $table->json('dose_times');
            $table->date('start_date');
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index(['patient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medications');
    }
};