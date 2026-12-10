<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAppointmentCreateTest extends TestCase
{
    use RefreshDatabase;

    private function staff(Role $role, string $email = 'test.staff@example.test'): Staff
    {
        return Staff::create([
            'name' => 'Dr. '.$role->value,
            'email' => $email,
            'password' => 'correct-horse-battery',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function patient(): Patient
    {
        return Patient::create([
            'name' => 'Maya Lin',
            'email' => 'maya@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ]);
    }

    private function clinicTime(int $days)
    {
        return now(config('app.clinic_timezone'))->addDays($days)->setTime(14, 0);
    }

    public static function roles(): array
    {
        return [
            'receptionist' => [Role::Receptionist],
            'clinician' => [Role::Clinician],
            'administrator' => [Role::Administrator],
        ];
    }

    #[DataProvider('roles')]
    public function test_every_staff_role_can_book_an_appointment(Role $role): void
    {
        $patient = $this->patient();
        $clinician = $this->staff(Role::Clinician, 'clinician@example.test');
        $staff = $role === Role::Clinician ? $clinician : $this->staff($role);
        $when = $this->clinicTime(2);

        $this->actingAs($staff, 'staff');
        $this->get("/admin/patients/{$patient->id}/appointments/create")
            ->assertOk()
            ->assertSee('Maya Lin');

        $this->post("/admin/patients/{$patient->id}/appointments", [
            'start_at' => $when->format('Y-m-d\TH:i'),
            'practitioner_id' => $clinician->id,
            'reason' => 'Follow-up visit',
        ])->assertRedirect();

        $appointment = Appointment::sole();
        $this->assertSame(AppointmentStatus::Booked, $appointment->status);
        $this->assertTrue($appointment->start_at->equalTo($when));
        $this->assertSame($clinician->id, $appointment->practitioner_id);
        $this->assertSame($patient->id, $appointment->patient_id);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'resource_type' => 'Appointment',
            'resource_id' => $appointment->id,
            'patient_id' => $patient->id,
            'actor_id' => $staff->id,
        ]);
    }

    public function test_a_booking_needs_a_future_time_a_clinician_and_a_reason(): void
    {
        $patient = $this->patient();
        $receptionist = $this->staff(Role::Receptionist);
        $this->actingAs($receptionist, 'staff');

        $url = "/admin/patients/{$patient->id}/appointments";
        $valid = [
            'start_at' => $this->clinicTime(2)->format('Y-m-d\TH:i'),
            'practitioner_id' => $this->staff(Role::Clinician, 'clinician@example.test')->id,
            'reason' => 'Follow-up visit',
        ];

        $this->post($url, [...$valid, 'start_at' => $this->clinicTime(-1)->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('start_at');
        $this->post($url, [...$valid, 'practitioner_id' => $receptionist->id])
            ->assertSessionHasErrors('practitioner_id');
        $this->post($url, [...$valid, 'reason' => ''])->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $patient = $this->patient();

        $this->get("/admin/patients/{$patient->id}/appointments/create")->assertRedirect('/admin/login');
        $this->post("/admin/patients/{$patient->id}/appointments", [])->assertRedirect('/admin/login');
    }

    public function test_a_staff_booking_appears_in_the_patients_app(): void
    {
        $patient = $this->patient();
        $clinician = $this->staff(Role::Clinician, 'clinician@example.test');
        $when = $this->clinicTime(2);

        $this->actingAs($this->staff(Role::Receptionist), 'staff')
            ->post("/admin/patients/{$patient->id}/appointments", [
                'start_at' => $when->format('Y-m-d\TH:i'),
                'practitioner_id' => $clinician->id,
                'reason' => 'Follow-up visit',
            ])->assertRedirect();

        $this->app['auth']->forgetGuards();

        $this->withToken($patient->createToken('test')->plainTextToken)
            ->getJson('/api/v1/Appointment')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.status', 'booked')
            ->assertJsonPath('entry.0.resource.reasonCode.0.text', 'Follow-up visit')
            ->assertJsonPath('entry.0.resource.participant.1.actor.reference', 'Practitioner/'.$clinician->id);
    }
}