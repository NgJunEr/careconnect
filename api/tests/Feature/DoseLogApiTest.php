<?php

namespace Tests\Feature;

use App\Enums\MedicationStatus;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoseLogApiTest extends TestCase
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

    private function today(): string
    {
        return now(config('app.clinic_timezone'))->toDateString();
    }

    private function signedInAs(Patient $patient): static
    {
        return $this->withToken($patient->createToken('test')->plainTextToken);
    }

    public function test_doses_require_a_token(): void
    {
        $this->getJson('/api/v1/MedicationAdministration')->assertUnauthorized();
        $this->postJson('/api/v1/MedicationAdministration', [])->assertUnauthorized();
    }

    public function test_a_patient_can_mark_a_dose_as_taken(): void
    {
        $maya = $this->patient();
        $medication = $this->medicationFor($maya);

        $this->signedInAs($maya)->postJson('/api/v1/MedicationAdministration', [
            'medication_id' => $medication->id,
            'scheduled_time' => '08:00',
        ])
            ->assertCreated()
            ->assertJsonPath('resourceType', 'MedicationAdministration')
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('subject.reference', 'Patient/'.$maya->id)
            ->assertJsonPath('request.reference', 'MedicationRequest/'.$medication->id)
            ->assertJsonPath('medicationCodeableConcept.text', 'Lisinopril 10 mg')
            ->assertJsonPath('extension.0.valueString', '08:00');

        $this->assertDatabaseHas('dose_logs', [
            'patient_id' => $maya->id,
            'medication_id' => $medication->id,
            'scheduled_date' => $this->today(),
            'scheduled_time' => '08:00',
        ]);
    }

    public function test_marking_the_same_dose_twice_keeps_one_record(): void
    {
        $maya = $this->patient();
        $medication = $this->medicationFor($maya);
        $payload = ['medication_id' => $medication->id, 'scheduled_time' => '08:00'];

        $this->signedInAs($maya)->postJson('/api/v1/MedicationAdministration', $payload)->assertCreated();
        $this->signedInAs($maya)->postJson('/api/v1/MedicationAdministration', $payload)->assertOk();

        $this->assertSame(1, DoseLog::count());
    }

    public function test_someone_elses_medication_looks_like_it_does_not_exist(): void
    {
        $maya = $this->patient();
        $other = $this->medicationFor($this->patient('other@example.test'));

        $this->signedInAs($maya)->postJson('/api/v1/MedicationAdministration', [
            'medication_id' => $other->id,
            'scheduled_time' => '08:00',
        ])->assertNotFound();

        $this->assertSame(0, DoseLog::count());
    }

    public function test_a_time_that_is_not_in_the_schedule_is_rejected(): void
    {
        $maya = $this->patient();
        $medication = $this->medicationFor($maya);

        $this->signedInAs($maya)->postJson('/api/v1/MedicationAdministration', [
            'medication_id' => $medication->id,
            'scheduled_time' => '09:00',
        ])->assertUnprocessable();

        $this->assertSame(0, DoseLog::count());
    }

    public function test_stopped_and_not_yet_started_medications_cannot_be_marked(): void
    {
        $maya = $this->patient();
        $stopped = $this->medicationFor($maya, ['status' => MedicationStatus::Stopped]);
        $future = $this->medicationFor($maya, ['start_date' => now()->addDays(10)->toDateString()]);

        foreach ([$stopped, $future] as $medication) {
            $this->signedInAs($maya)->postJson('/api/v1/MedicationAdministration', [
                'medication_id' => $medication->id,
                'scheduled_time' => '08:00',
            ])->assertUnprocessable();
        }

        $this->assertSame(0, DoseLog::count());
    }

    public function test_a_patient_lists_only_their_own_doses_for_the_day(): void
    {
        $maya = $this->patient();
        $medication = $this->medicationFor($maya);
        $yesterday = now(config('app.clinic_timezone'))->subDay()->toDateString();

        foreach ([[$this->today(), '08:00'], [$yesterday, '20:00']] as [$date, $time]) {
            DoseLog::create([
                'patient_id' => $maya->id,
                'medication_id' => $medication->id,
                'scheduled_date' => $date,
                'scheduled_time' => $time,
                'taken_at' => now(),
            ]);
        }
        $theirs = $this->medicationFor($this->patient('other@example.test'));
        DoseLog::create([
            'patient_id' => $theirs->patient_id,
            'medication_id' => $theirs->id,
            'scheduled_date' => $this->today(),
            'scheduled_time' => '08:00',
            'taken_at' => now(),
        ]);

        $this->signedInAs($maya)->getJson('/api/v1/MedicationAdministration')
            ->assertOk()
            ->assertJsonPath('resourceType', 'Bundle')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.extension.0.valueString', '08:00');

        $this->signedInAs($maya)->getJson('/api/v1/MedicationAdministration?date='.$yesterday)
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('entry.0.resource.extension.0.valueString', '20:00');
    }

    public function test_a_patient_can_undo_their_own_dose(): void
    {
        $maya = $this->patient();
        $medication = $this->medicationFor($maya);
        $log = DoseLog::create([
            'patient_id' => $maya->id,
            'medication_id' => $medication->id,
            'scheduled_date' => $this->today(),
            'scheduled_time' => '08:00',
            'taken_at' => now(),
        ]);

        $this->signedInAs($maya)->deleteJson('/api/v1/MedicationAdministration/'.$log->id)->assertNoContent();

        $this->assertSame(0, DoseLog::count());
    }

    public function test_a_patient_cannot_undo_someone_elses_dose(): void
    {
        $maya = $this->patient();
        $theirs = $this->medicationFor($this->patient('other@example.test'));
        $log = DoseLog::create([
            'patient_id' => $theirs->patient_id,
            'medication_id' => $theirs->id,
            'scheduled_date' => $this->today(),
            'scheduled_time' => '08:00',
            'taken_at' => now(),
        ]);

        $this->signedInAs($maya)->deleteJson('/api/v1/MedicationAdministration/'.$log->id)->assertNotFound();

        $this->assertSame(1, DoseLog::count());
    }

    public function test_marking_a_dose_is_audited(): void
    {
        $maya = $this->patient();
        $medication = $this->medicationFor($maya);

        $this->signedInAs($maya)->postJson('/api/v1/MedicationAdministration', [
            'medication_id' => $medication->id,
            'scheduled_time' => '20:00',
        ])->assertCreated();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'resource_type' => 'MedicationAdministration',
            'patient_id' => $maya->id,
        ]);
    }
}