<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuditTest extends TestCase
{
    use RefreshDatabase;

    private function signInStaff(): void
    {
        $this->actingAs(Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Receptionist,
            'is_active' => true,
        ]), 'staff');
    }

    private function appointment(AppointmentStatus $status = AppointmentStatus::Proposed): Appointment
    {
        $patient = Patient::create([
            'name' => 'Maya Lin',
            'email' => 'maya.lin@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ]);

        return Appointment::create([
            'patient_id' => $patient->id,
            'status' => $status,
            'requested_start' => now()->addDays(3),
            'reason' => 'Check-up',
        ]);
    }

    public function test_viewing_appointments_is_recorded(): void
    {
        $appointment = $this->appointment();
        $this->signInStaff();

        $this->get('/admin/appointments')->assertOk();
        $this->get('/admin/appointments/'.$appointment->id)->assertOk();

        $this->assertSame(['read', 'read'], AuditLog::orderBy('id')->pluck('action')->all());
        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'staff',
            'resource_id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
        ]);
    }

    public function test_a_staff_change_is_recorded(): void
    {
        $appointment = $this->appointment();
        $this->signInStaff();

        $this->post('/admin/appointments/'.$appointment->id.'/cancel', [
            'cancellation_reason' => 'Clinic closed',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', [
            'actor_role' => 'receptionist',
            'action' => 'update',
            'resource_id' => $appointment->id,
            'outcome' => 'success',
        ]);
    }

    public function test_a_refused_change_is_recorded_as_denied(): void
    {
        $appointment = $this->appointment(AppointmentStatus::Cancelled);
        $this->signInStaff();

        $this->post('/admin/appointments/'.$appointment->id.'/cancel', [
            'cancellation_reason' => 'Again',
        ])->assertStatus(409);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'resource_id' => $appointment->id,
            'outcome' => 'denied',
        ]);
    }
}