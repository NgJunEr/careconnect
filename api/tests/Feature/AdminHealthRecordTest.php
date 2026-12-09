<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Allergy;
use App\Models\Condition;
use App\Models\Observation;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminHealthRecordTest extends TestCase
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

    private function url(Patient $patient, string $path = ''): string
    {
        return rtrim("/admin/patients/{$patient->id}/health/{$path}", '/');
    }

    public function test_a_clinician_can_add_an_allergy_and_a_condition(): void
    {
        $patient = $this->patient();
        $clinician = $this->signInStaff(Role::Clinician);

        $this->post($this->url($patient, 'allergies'), [
            'substance' => 'Penicillin',
            'reaction' => 'Skin rash',
            'criticality' => 'high',
        ])->assertRedirect();

        $this->post($this->url($patient, 'conditions'), [
            'name' => 'Hypertension',
            'onset_date' => '2024-03-01',
        ])->assertRedirect();

        $this->assertSame($clinician->id, Allergy::sole()->recorder_id);
        $this->assertSame($clinician->id, Condition::sole()->recorder_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'resource_type' => 'AllergyIntolerance']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'resource_type' => 'Condition']);

        $this->get($this->url($patient))->assertOk()->assertSee('Penicillin')->assertSee('Hypertension');
    }

    public function test_vitals_are_entered_in_clinic_time_and_stored_in_utc(): void
    {
        $patient = $this->patient();
        $this->signInStaff(Role::Clinician);

        $this->post($this->url($patient, 'vitals'), [
            'type' => 'blood_pressure',
            'value' => '120',
            'value_secondary' => '80',
            'measured_at' => '2026-12-01T14:00',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('2026-12-01 06:00:00', Observation::sole()->effective_at->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'resource_type' => 'Observation']);
    }

    public function test_blood_pressure_needs_both_numbers(): void
    {
        $patient = $this->patient();
        $this->signInStaff(Role::Clinician);

        $this->post($this->url($patient, 'vitals'), [
            'type' => 'blood_pressure',
            'value' => '120',
            'measured_at' => '2026-12-01T14:00',
        ])->assertSessionHasErrors('value_secondary');

        $this->assertDatabaseCount('observations', 0);
    }

    public function test_a_clinician_can_close_an_allergy_and_a_condition(): void
    {
        $patient = $this->patient();
        $allergy = Allergy::create(['patient_id' => $patient->id, 'substance' => 'Penicillin']);
        $condition = Condition::create(['patient_id' => $patient->id, 'name' => 'Hypertension']);
        $this->signInStaff(Role::Clinician);

        $this->post($this->url($patient, "allergies/{$allergy->id}/inactivate"))->assertRedirect();
        $this->post($this->url($patient, "conditions/{$condition->id}/resolve"))->assertRedirect();

        $this->assertSame('inactive', $allergy->fresh()->status);
        $this->assertSame('resolved', $condition->fresh()->status);
    }

    public function test_a_record_cannot_be_changed_through_another_patient(): void
    {
        $allergy = Allergy::create(['patient_id' => $this->patient()->id, 'substance' => 'Penicillin']);
        $other = $this->patient('other@example.test');
        $this->signInStaff(Role::Clinician);

        $this->post($this->url($other, "allergies/{$allergy->id}/inactivate"))->assertNotFound();

        $this->assertSame('active', $allergy->fresh()->status);
    }

    public static function nonClinicians(): array
    {
        return [
            'receptionist' => [Role::Receptionist],
            'administrator' => [Role::Administrator],
        ];
    }

    #[DataProvider('nonClinicians')]
    public function test_other_roles_cannot_see_or_add_health_records(Role $role): void
    {
        $patient = $this->patient();
        $this->signInStaff($role);

        $this->get($this->url($patient))->assertForbidden();
        $this->post($this->url($patient, 'allergies'), ['substance' => 'Penicillin', 'criticality' => 'low'])
            ->assertForbidden();

        $this->assertDatabaseCount('allergies', 0);
    }
}