<?php

namespace Tests\Feature;

use App\Enums\MedicationStatus;
use App\Enums\Role;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDoseHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function signInStaff(Role $role): void
    {
        $this->actingAs(Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => $role,
            'is_active' => true,
        ]), 'staff');
    }

    private function patient(string $email = 'maya@example.test'): Patient
    {
        return Patient::create([
            'name' => 'Maya Lin',
            'email' => $email,
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ]);
    }

    private function medicationFor(Patient $patient, array $overrides = []): Medication
    {
        return Medication::create(array_merge([
            'patient_id' => $patient->id,
            'name' => 'Lisinopril 10 mg',
            'dosage_text' => 'Take 1 tablet.',
            'dose_times' => ['08:00', '20:00'],
            'start_date' => '2026-01-15',
            'status' => MedicationStatus::Active,
        ], $overrides));
    }

    private function take(Medication $medication, string $date, string $time): void
    {
        DoseLog::create([
            'patient_id' => $medication->patient_id,
            'medication_id' => $medication->id,
            'scheduled_date' => $date,
            'scheduled_time' => $time,
            'taken_at' => now(),
        ]);
    }

    private function today(): string
    {
        return now(config('app.clinic_timezone'))->toDateString();
    }

    public function test_a_clinician_sees_how_many_doses_were_taken_in_the_last_week(): void
    {
        $patient = $this->patient();
        $medication = $this->medicationFor($patient);
        $this->take($medication, $this->today(), '08:00');
        $this->take($medication, now(config('app.clinic_timezone'))->subDay()->toDateString(), '20:00');
        // Older than the 7-day window: not counted.
        $this->take($medication, now(config('app.clinic_timezone'))->subDays(10)->toDateString(), '08:00');
        $this->signInStaff(Role::Clinician);

        $this->get(route('admin.medications.index', $patient))
            ->assertOk()
            ->assertSee('2 of 14');
    }

    public function test_a_medication_started_today_only_counts_from_its_start(): void
    {
        $patient = $this->patient();
        $this->medicationFor($patient, ['start_date' => $this->today()]);
        $this->signInStaff(Role::Clinician);

        $this->get(route('admin.medications.index', $patient))
            ->assertOk()
            ->assertSee('0 of 2');
    }

    public function test_the_recent_doses_list_shows_only_this_patients_doses(): void
    {
        $patient = $this->patient();
        $this->take($this->medicationFor($patient), $this->today(), '08:00');
        $other = $this->medicationFor($this->patient('other@example.test'), ['name' => 'Atorvastatin 20 mg']);
        $this->take($other, $this->today(), '20:00');
        $this->signInStaff(Role::Clinician);

        $this->get(route('admin.medications.index', $patient))
            ->assertOk()
            ->assertSee('Recent doses')
            ->assertDontSee('Atorvastatin 20 mg');
    }

    public function test_receptionists_still_cannot_open_the_medications_page(): void
    {
        $patient = $this->patient();
        $this->signInStaff(Role::Receptionist);

        $this->get(route('admin.medications.index', $patient))->assertForbidden();
    }
}