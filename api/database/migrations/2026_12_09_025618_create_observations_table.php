<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('recorder_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('type');
            $table->decimal('value', 6, 1);                        // systolic for blood pressure
            $table->decimal('value_secondary', 6, 1)->nullable();  // diastolic
            $table->dateTime('effective_at');                      // when measured (UTC)
            $table->timestamps();

            $table->index(['patient_id', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observations');
    }
};