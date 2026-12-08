<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function entry(): AuditLog
    {
        $staff = Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Receptionist,
            'is_active' => true,
        ]);

        return AuditLog::record($staff, 'update', 'Appointment', 5, 1);
    }

    public function test_an_entry_records_who_did_what(): void
    {
        $this->entry();

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'staff',
            'actor_role' => 'receptionist',
            'action' => 'update',
            'resource_type' => 'Appointment',
            'resource_id' => 5,
            'patient_id' => 1,
            'outcome' => 'success',
        ]);
    }

    public function test_an_entry_cannot_be_changed(): void
    {
        $this->expectException(LogicException::class);

        $this->entry()->update(['action' => 'read']);
    }

    public function test_an_entry_cannot_be_deleted(): void
    {
        $this->expectException(LogicException::class);

        $this->entry()->delete();
    }

    private function signInPatient(): Patient
    {
        $patient = Patient::create([
            'name' => 'Maya Lin',
            'email' => 'maya.lin@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ]);

        $this->withToken($patient->createToken('test')->plainTextToken);

        return $patient;
    }

    public function test_patient_appointment_actions_are_recorded(): void
    {
        $patient = $this->signInPatient();

        $id = $this->postJson('/api/v1/Appointment', [
            'requested_start' => now()->addDays(3)->toIso8601String(),
            'reason' => 'Check-up',
        ])->assertCreated()->json('id');

        $this->getJson('/api/v1/Appointment')->assertOk();
        $this->getJson('/api/v1/Appointment/' . $id)->assertOk();
        $this->deleteJson('/api/v1/Appointment/' . $id)->assertOk();

        $this->assertSame(
            ['create', 'read', 'read', 'update'],
            AuditLog::orderBy('id')->pluck('action')->all()
        );
        $this->assertSame(4, AuditLog::where('patient_id', $patient->id)->count());
    }

    public function test_reading_the_profile_is_recorded(): void
    {
        $patient = $this->signInPatient();

        $this->getJson('/api/v1/Patient/me')->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'patient',
            'resource_type' => 'Patient',
            'resource_id' => $patient->id,
        ]);
    }
}
