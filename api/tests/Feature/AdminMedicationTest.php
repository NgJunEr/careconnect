<?php

namespace Tests\Feature;

use App\Enums\MedicationStatus;
use App\Enums\Role;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminMedicationTest extends TestCase
{
    use RefreshDatabase;

    private function signInStaff(Role $role): Staff
    {
        $staff = Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => $role,
            'is_active' => true,
        ]);

        $this->actingAs($staff, 'staff');

        return $staff;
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

    private function medicationFor(Patient $patient): Medication
    {
        return Medication::create([
            'patient_id' => $patient->id,
            'name' => 'Lisinopril 10 mg',
            'dosage_text' => 'Take 1 tablet every morning.',
            'dose_times' => ['08:00'],
            'start_date' => '2026-01-15',
            'status' => MedicationStatus::Active,
        ]);
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Atorvastatin 20 mg',
            'dosage_text' => 'Take 1 tablet with the evening meal.',
            'dose_times' => ['20:00', '08:00', ''],
            'start_date' => '2026-12-09',
        ], $overrides);
    }

    public function test_a_clinician_can_add_a_medication(): void
    {
        $patient = $this->patient();
        $clinician = $this->signInStaff(Role::Clinician);

        $this->post("/admin/patients/{$patient->id}/medications", $this->form())->assertRedirect();

        $medication = Medication::sole();
        $this->assertSame(['08:00', '20:00'], $medication->dose_times);
        $this->assertSame($clinician->id, $medication->prescriber_id);
        $this->assertSame(MedicationStatus::Active, $medication->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'resource_type' => 'MedicationRequest']);

        $this->get("/admin/patients/{$patient->id}/medications")
            ->assertOk()
            ->assertSee('Atorvastatin 20 mg');
    }

    public static function nonClinicians(): array
    {
        return [
            'receptionist' => [Role::Receptionist],
            'administrator' => [Role::Administrator],
        ];
    }

    #[DataProvider('nonClinicians')]
    public function test_other_roles_cannot_see_or_add_medications(Role $role): void
    {
        $patient = $this->patient();
        $this->signInStaff($role);

        $this->get("/admin/patients/{$patient->id}/medications")->assertForbidden();
        $this->post("/admin/patients/{$patient->id}/medications", $this->form())->assertForbidden();

        $this->assertDatabaseCount('medications', 0);
    }

    public function test_at_least_one_dose_time_is_required(): void
    {
        $patient = $this->patient();
        $this->signInStaff(Role::Clinician);

        $this->post("/admin/patients/{$patient->id}/medications", $this->form(['dose_times' => ['', '', '']]))
            ->assertSessionHasErrors('dose_times');

        $this->assertDatabaseCount('medications', 0);
    }

    public function test_a_clinician_can_stop_a_medication(): void
    {
        $patient = $this->patient();
        $medication = $this->medicationFor($patient);
        $this->signInStaff(Role::Clinician);

        $this->post("/admin/patients/{$patient->id}/medications/{$medication->id}/stop")->assertRedirect();

        $this->assertSame(MedicationStatus::Stopped, $medication->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'resource_type' => 'MedicationRequest']);
    }

    public function test_a_medication_cannot_be_stopped_through_another_patient(): void
    {
        $medication = $this->medicationFor($this->patient());
        $other = $this->patient('other@example.test');
        $this->signInStaff(Role::Clinician);

        $this->post("/admin/patients/{$other->id}/medications/{$medication->id}/stop")->assertNotFound();

        $this->assertSame(MedicationStatus::Active, $medication->fresh()->status);
    }
}