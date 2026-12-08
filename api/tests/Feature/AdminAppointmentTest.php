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

class AdminAppointmentTest extends TestCase
{
    use RefreshDatabase;

    private function staff(Role $role, bool $active = true): Staff
    {
        return Staff::create([
            'name' => 'Test '.$role->value,
            'email' => uniqid().'@example.test',
            'password' => 'correct-horse-battery',
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    private function appointment(array $overrides = []): Appointment
    {
        $patient = Patient::create([
            'name' => 'Maya Lin',
            'email' => uniqid().'@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ]);

        return Appointment::create(array_merge([
            'patient_id' => $patient->id,
            'status' => AppointmentStatus::Proposed,
            'requested_start' => now()->addDays(3),
            'reason' => 'Blood pressure review',
        ], $overrides));
    }

    private function asReceptionist(): static
    {
        return $this->actingAs($this->staff(Role::Receptionist), 'staff');
    }

    private function url(Appointment $appointment, string $action = ''): string
    {
        return rtrim('/admin/appointments/'.$appointment->id.'/'.$action, '/');
    }

    private function clinicTime(int $days): string
    {
        return now(config('app.clinic_timezone'))->addDays($days)->setTime(14, 0)->format('Y-m-d\TH:i');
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
    public function test_every_staff_role_can_open_appointments(Role $role): void
    {
        $appointment = $this->appointment();

        $this->actingAs($this->staff($role), 'staff');

        $this->get('/admin/appointments')->assertOk()->assertSee('Pending requests')->assertSee('Maya Lin');
        $this->get($this->url($appointment))->assertOk()->assertSee('Confirm booking');
    }

    public function test_guests_cannot_change_an_appointment(): void
    {
        $appointment = $this->appointment();

        $this->post($this->url($appointment, 'cancel'), ['cancellation_reason' => 'No'])
            ->assertRedirect('/admin/login');

        $this->assertSame(AppointmentStatus::Proposed, $appointment->fresh()->status);
    }

    public function test_deactivated_staff_cannot_open_appointments(): void
    {
        $this->actingAs($this->staff(Role::Receptionist, active: false), 'staff')
            ->get('/admin/appointments')
            ->assertForbidden();
    }

    public function test_confirming_books_the_time_and_stores_utc(): void
    {
        $appointment = $this->appointment();
        $clinician = $this->staff(Role::Clinician);
        $time = $this->clinicTime(4);

        $this->asReceptionist()->post($this->url($appointment, 'confirm'), [
            'start_at' => $time,
            'practitioner_id' => $clinician->id,
        ])->assertRedirect($this->url($appointment));

        $appointment->refresh();
        $this->assertSame(AppointmentStatus::Booked, $appointment->status);
        $this->assertSame($clinician->id, (int) $appointment->practitioner_id);
        // 14:00 in Malaysia is 06:00 UTC.
        $this->assertSame('06:00', $appointment->start_at->format('H:i'));
    }

    public function test_a_booking_can_be_rescheduled(): void
    {
        $appointment = $this->appointment([
            'status' => AppointmentStatus::Booked,
            'start_at' => now()->addDays(2),
        ]);
        $time = $this->clinicTime(6);

        $this->asReceptionist()->post($this->url($appointment, 'confirm'), [
            'start_at' => $time,
            'practitioner_id' => $this->staff(Role::Clinician)->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            $time,
            $appointment->fresh()->start_at->setTimezone(config('app.clinic_timezone'))->format('Y-m-d\TH:i')
        );
    }

    public function test_confirming_needs_a_future_time_and_an_active_clinician(): void
    {
        $appointment = $this->appointment();

        $this->asReceptionist()->post($this->url($appointment, 'confirm'), [
            'start_at' => $this->clinicTime(-1),
            'practitioner_id' => $this->staff(Role::Clinician, active: false)->id,
        ])->assertSessionHasErrors(['start_at', 'practitioner_id']);

        $this->assertSame(AppointmentStatus::Proposed, $appointment->fresh()->status);
    }

    public function test_declining_requires_a_reason(): void
    {
        $appointment = $this->appointment();

        $this->asReceptionist()->post($this->url($appointment, 'cancel'), [])
            ->assertSessionHasErrors('cancellation_reason');

        $this->assertSame(AppointmentStatus::Proposed, $appointment->fresh()->status);
    }

    public function test_a_request_can_be_declined_with_a_reason(): void
    {
        $appointment = $this->appointment();

        $this->asReceptionist()->post($this->url($appointment, 'cancel'), [
            'cancellation_reason' => 'Clinic closed that day',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'cancelled',
            'cancellation_reason' => 'Clinic closed that day',
        ]);
    }

    public static function outcomes(): array
    {
        return [
            'fulfilled' => ['fulfilled'],
            'no-show' => ['noshow'],
        ];
    }

    #[DataProvider('outcomes')]
    public function test_a_past_booking_can_be_given_an_outcome(string $outcome): void
    {
        $appointment = $this->appointment([
            'status' => AppointmentStatus::Booked,
            'start_at' => now()->subHour(),
        ]);

        $this->asReceptionist()->post($this->url($appointment, $outcome))
            ->assertRedirect($this->url($appointment));

        $this->assertSame($outcome, $appointment->fresh()->status->value);
    }

    #[DataProvider('outcomes')]
    public function test_a_future_booking_cannot_be_given_an_outcome(string $outcome): void
    {
        $appointment = $this->appointment([
            'status' => AppointmentStatus::Booked,
            'start_at' => now()->addDay(),
        ]);

        $this->asReceptionist()->post($this->url($appointment, $outcome))->assertStatus(409);

        $this->assertSame(AppointmentStatus::Booked, $appointment->fresh()->status);
    }

    public function test_a_closed_appointment_cannot_be_changed(): void
    {
        $appointment = $this->appointment(['status' => AppointmentStatus::Cancelled]);

        $this->asReceptionist()->post($this->url($appointment, 'confirm'), [
            'start_at' => $this->clinicTime(4),
            'practitioner_id' => $this->staff(Role::Clinician)->id,
        ])->assertStatus(409);

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
    }
}
