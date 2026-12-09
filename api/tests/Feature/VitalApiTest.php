<?php

namespace Tests\Feature;

use App\Enums\VitalType;
use App\Models\Observation;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VitalApiTest extends TestCase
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

    private function vital(Patient $patient, VitalType $type, int $value, ?int $second = null): void
    {
        Observation::create([
            'patient_id' => $patient->id,
            'type' => $type,
            'value' => $value,
            'value_secondary' => $second,
            'effective_at' => '2026-12-01 02:00:00',
        ]);
    }

    public function test_a_patient_sees_only_their_own_blood_pressure(): void
    {
        $maya = $this->patient();
        $this->vital($maya, VitalType::BloodPressure, 120, 80);
        $this->vital($this->patient('other@example.test'), VitalType::BloodPressure, 150, 95);

        $this->withToken($maya->createToken('test')->plainTextToken)
            ->getJson('/api/v1/Observation')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.resourceType', 'Observation')
            ->assertJsonPath('entry.0.resource.status', 'final')
            ->assertJsonPath('entry.0.resource.category.0.coding.0.code', 'vital-signs')
            ->assertJsonPath('entry.0.resource.code.coding.0.code', '85354-9')
            ->assertJsonPath('entry.0.resource.component.0.valueQuantity.value', 120)
            ->assertJsonPath('entry.0.resource.component.1.valueQuantity.value', 80)
            ->assertJsonPath('entry.0.resource.effectiveDateTime', '2026-12-01T02:00:00+00:00');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'read',
            'resource_type' => 'Observation',
            'patient_id' => $maya->id,
        ]);
    }

    public function test_heart_rate_has_a_single_value(): void
    {
        $maya = $this->patient();
        $this->vital($maya, VitalType::HeartRate, 72);

        $this->withToken($maya->createToken('test')->plainTextToken)
            ->getJson('/api/v1/Observation')
            ->assertOk()
            ->assertJsonPath('entry.0.resource.code.coding.0.code', '8867-4')
            ->assertJsonPath('entry.0.resource.valueQuantity.value', 72)
            ->assertJsonPath('entry.0.resource.valueQuantity.unit', '/min')
            ->assertJsonMissingPath('entry.0.resource.component');
    }
}