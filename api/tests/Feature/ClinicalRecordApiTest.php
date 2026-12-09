<?php

namespace Tests\Feature;

use App\Models\Allergy;
use App\Models\Condition;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicalRecordApiTest extends TestCase
{
    use RefreshDatabase;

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

    private function signedInAs(Patient $patient): static
    {
        return $this->withToken($patient->createToken('test')->plainTextToken);
    }

    public function test_clinical_records_require_a_token(): void
    {
        $this->getJson('/api/v1/AllergyIntolerance')->assertUnauthorized();
        $this->getJson('/api/v1/Condition')->assertUnauthorized();
    }

    public function test_a_patient_sees_only_their_own_allergies(): void
    {
        $maya = $this->patient();
        Allergy::create([
            'patient_id' => $maya->id,
            'substance' => 'Penicillin',
            'reaction' => 'Skin rash',
            'criticality' => 'high',
        ]);
        Allergy::create([
            'patient_id' => $this->patient('other@example.test')->id,
            'substance' => 'Peanut',
            'criticality' => 'low',
        ]);

        $this->signedInAs($maya)->getJson('/api/v1/AllergyIntolerance')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.resourceType', 'AllergyIntolerance')
            ->assertJsonPath('entry.0.resource.clinicalStatus.coding.0.code', 'active')
            ->assertJsonPath('entry.0.resource.code.text', 'Penicillin')
            ->assertJsonPath('entry.0.resource.criticality', 'high')
            ->assertJsonPath('entry.0.resource.reaction.0.manifestation.0.text', 'Skin rash')
            ->assertJsonPath('entry.0.resource.patient.reference', 'Patient/'.$maya->id);
    }

    public function test_a_patient_sees_only_their_own_conditions(): void
    {
        $maya = $this->patient();
        Condition::create([
            'patient_id' => $maya->id,
            'name' => 'Hypertension',
            'onset_date' => '2024-03-01',
        ]);
        Condition::create([
            'patient_id' => $this->patient('other@example.test')->id,
            'name' => 'Asthma',
        ]);

        $this->signedInAs($maya)->getJson('/api/v1/Condition')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.resourceType', 'Condition')
            ->assertJsonPath('entry.0.resource.clinicalStatus.coding.0.code', 'active')
            ->assertJsonPath('entry.0.resource.code.text', 'Hypertension')
            ->assertJsonPath('entry.0.resource.onsetDateTime', '2024-03-01')
            ->assertJsonPath('entry.0.resource.subject.reference', 'Patient/'.$maya->id);
    }

    public function test_reading_clinical_records_is_audited(): void
    {
        $maya = $this->patient();

        $this->signedInAs($maya)->getJson('/api/v1/AllergyIntolerance')->assertOk();
        $this->signedInAs($maya)->getJson('/api/v1/Condition')->assertOk();

        foreach (['AllergyIntolerance', 'Condition'] as $type) {
            $this->assertDatabaseHas('audit_logs', [
                'action' => 'read',
                'resource_type' => $type,
                'patient_id' => $maya->id,
            ]);
        }
    }
}