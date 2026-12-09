<?php

namespace Tests\Feature;

use App\Enums\MedicationStatus;
use App\Models\Medication;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicationApiTest extends TestCase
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

    private function medicationFor(Patient $patient, string $name): Medication
    {
        return Medication::create([
            'patient_id' => $patient->id,
            'name' => $name,
            'dosage_text' => 'Take 1 tablet every morning.',
            'dose_times' => ['08:00'],
            'start_date' => '2026-01-15',
            'status' => MedicationStatus::Active,
        ]);
    }

    public function test_medications_require_a_token(): void
    {
        $this->getJson('/api/v1/MedicationRequest')->assertUnauthorized();
    }

    public function test_a_patient_sees_only_their_own_medications(): void
    {
        $maya = $this->patient();
        $this->medicationFor($maya, 'Lisinopril 10 mg');
        $this->medicationFor($this->patient('other@example.test'), 'Atorvastatin 20 mg');

        $this->withToken($maya->createToken('test')->plainTextToken)
            ->getJson('/api/v1/MedicationRequest')
            ->assertOk()
            ->assertJsonPath('resourceType', 'Bundle')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.resourceType', 'MedicationRequest')
            ->assertJsonPath('entry.0.resource.status', 'active')
            ->assertJsonPath('entry.0.resource.intent', 'order')
            ->assertJsonPath('entry.0.resource.medicationCodeableConcept.text', 'Lisinopril 10 mg')
            ->assertJsonPath('entry.0.resource.subject.reference', 'Patient/'.$maya->id)
            ->assertJsonPath('entry.0.resource.dosageInstruction.0.text', 'Take 1 tablet every morning.')
            ->assertJsonPath('entry.0.resource.dosageInstruction.0.timing.repeat.timeOfDay.0', '08:00:00');
    }

    public function test_reading_medications_is_audited(): void
    {
        $maya = $this->patient();

        $this->withToken($maya->createToken('test')->plainTextToken)
            ->getJson('/api/v1/MedicationRequest')
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'read',
            'resource_type' => 'MedicationRequest',
            'patient_id' => $maya->id,
        ]);
    }
}