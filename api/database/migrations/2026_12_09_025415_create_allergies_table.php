<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allergies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('recorder_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('substance');
            $table->string('reaction')->nullable();
            $table->string('criticality')->default('low'); // low or high
            $table->string('status')->default('active');   // active or inactive
            $table->timestamps();

            $table->index(['patient_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allergies');
    }
};