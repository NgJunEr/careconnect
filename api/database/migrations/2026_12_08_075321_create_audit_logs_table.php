<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // No foreign keys: history must stay even if an account is removed.
            $table->string('actor_type');               // patient or staff
            $table->unsignedBigInteger('actor_id');
            $table->string('actor_role')->nullable();   // staff only
            $table->string('action');                   // read, create, update
            $table->string('resource_type');            // e.g. Appointment
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->unsignedBigInteger('patient_id')->nullable();
            $table->string('outcome')->default('success');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['patient_id', 'created_at']);
            $table->index(['actor_type', 'actor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};