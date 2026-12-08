<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentApiTest extends TestCase
{
    use RefreshDatabase;

    private function patient(string $email = 'maya.lin@example.test'): Patient
    {
        return Patient::create([
            'name' => 'Maya Lin',
            'email' => $email,
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ]);
    }

    /** Sends the next request as this patient, with a real Sanctum token. */
    private function signedInAs(Patient $patient): static
    {
        return $this->withToken($patient->createToken('test')->plainTextToken);
    }

    private function staff(Role $role, string $email, bool $active = true): Staff
    {
        return Staff::create([
            'name' => 'Dr. Samuel Chen',
            'email' => $email,
            'password' => 'correct-horse-battery',
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    private function appointmentFor(Patient $patient, array $overrides = []): Appointment
    {
        return Appointment::create(array_merge([
            'patient_id' => $patient->id,
            'status' => AppointmentStatus::Proposed,
            'requested_start' => now()->addDays(3),
            'reason' => 'Blood pressure review',
        ], $overrides));
    }

    public function test_appointments_require_a_token(): void
    {
        $this->getJson('/api/v1/Appointment')->assertUnauthorized();
    }

    public function test_patient_can_request_an_appointment(): void
    {
        $patient = $this->patient();
        $clinician = $this->staff(Role::Clinician, 'samuel.chen@example.test');

        $this->signedInAs($patient)->postJson('/api/v1/Appointment', [
            'requested_start' => now()->addDays(5)->toIso8601String(),
            'practitioner_id' => $clinician->id,
            'reason' => 'Blood pressure review',
        ])
            ->assertCreated()
            ->assertJsonPath('resourceType', 'Appointment')
            ->assertJsonPath('status', 'proposed')
            ->assertJsonPath('reasonCode.0.text', 'Blood pressure review')
            ->assertJsonPath('participant.0.actor.reference', 'Patient/'.$patient->id)
            ->assertJsonPath('participant.1.actor.reference', 'Practitioner/'.$clinician->id)
            ->assertJsonStructure(['requestedPeriod' => ['*' => ['start']]])
            ->assertJsonMissingPath('start');

        $this->assertDatabaseHas('appointments', [
            'patient_id' => $patient->id,
            'status' => 'proposed',
        ]);
    }

    public function test_times_with_an_offset_are_stored_as_utc(): void
    {
        $local = now()->addDays(5)->setTimezone('Asia/Kuala_Lumpur')->setTime(14, 0);

        $this->signedInAs($this->patient())->postJson('/api/v1/Appointment', [
            'requested_start' => $local->toIso8601String(), // ends in +08:00
            'reason' => 'Check-up',
        ])->assertCreated();

        $this->assertTrue(Appointment::first()->requested_start->equalTo($local));
    }

    public function test_a_request_in_the_past_is_rejected(): void
    {
        $this->signedInAs($this->patient())->postJson('/api/v1/Appointment', [
            'requested_start' => now()->subDay()->toIso8601String(),
            'reason' => 'Check-up',
        ])->assertUnprocessable()->assertJsonValidationErrors('requested_start');
    }

    public function test_a_reason_is_required(): void
    {
        $this->signedInAs($this->patient())->postJson('/api/v1/Appointment', [
            'requested_start' => now()->addDays(2)->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors('reason');
    }

    public function test_only_active_clinicians_can_be_requested(): void
    {
        $receptionist = $this->staff(Role::Receptionist, 'jordan.reyes@example.test');

        $this->signedInAs($this->patient())->postJson('/api/v1/Appointment', [
            'requested_start' => now()->addDays(2)->toIso8601String(),
            'practitioner_id' => $receptionist->id,
            'reason' => 'Check-up',
        ])->assertUnprocessable()->assertJsonValidationErrors('practitioner_id');
    }

    public function test_a_patient_only_lists_their_own_appointments(): void
    {
        $maya = $this->patient();
        $other = $this->patient('other.patient@example.test');
        $this->appointmentFor($maya);
        $this->appointmentFor($other);

        $this->signedInAs($maya)->getJson('/api/v1/Appointment')
            ->assertOk()
            ->assertJsonPath('resourceType', 'Bundle')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.resourceType', 'Appointment');
    }

    public function test_a_patient_can_view_their_own_appointment(): void
    {
        $maya = $this->patient();
        $appointment = $this->appointmentFor($maya);

        $this->signedInAs($maya)->getJson('/api/v1/Appointment/'.$appointment->id)
            ->assertOk()
            ->assertJsonPath('id', (string) $appointment->id);
    }

    public function test_another_patients_appointment_looks_like_it_does_not_exist(): void
    {
        $other = $this->patient('other.patient@example.test');
        $appointment = $this->appointmentFor($other);

        $this->signedInAs($this->patient())->getJson('/api/v1/Appointment/'.$appointment->id)
            ->assertNotFound();
    }

    public function test_a_patient_can_cancel_their_own_appointment(): void
    {
        $maya = $this->patient();
        $appointment = $this->appointmentFor($maya);

        $this->signedInAs($maya)->deleteJson('/api/v1/Appointment/'.$appointment->id)
            ->assertOk()
            ->assertJsonPath('status', 'cancelled')
            ->assertJsonPath('cancelationReason.text', 'Cancelled by patient');

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'cancelled']);
    }

    public function test_a_finished_appointment_cannot_be_cancelled(): void
    {
        $maya = $this->patient();
        $appointment = $this->appointmentFor($maya, ['status' => AppointmentStatus::Fulfilled]);

        $this->signedInAs($maya)->deleteJson('/api/v1/Appointment/'.$appointment->id)
            ->assertStatus(409);
    }

    public function test_a_patient_cannot_cancel_someone_elses_appointment(): void
    {
        $other = $this->patient('other.patient@example.test');
        $appointment = $this->appointmentFor($other);

        $this->signedInAs($this->patient())->deleteJson('/api/v1/Appointment/'.$appointment->id)
            ->assertNotFound();

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'proposed']);
    }

    public function test_only_active_clinicians_are_listed_as_practitioners(): void
    {
        $this->staff(Role::Clinician, 'active.clinician@example.test');
        $this->staff(Role::Clinician, 'inactive.clinician@example.test', active: false);
        $this->staff(Role::Receptionist, 'receptionist@example.test');

        $this->signedInAs($this->patient())->getJson('/api/v1/Practitioner')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.resourceType', 'Practitioner');
    }
}