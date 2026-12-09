<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAuditTest extends TestCase
{
    use RefreshDatabase;

    private function patient(bool $active = true): Patient
    {
        return Patient::create([
            'name' => 'Maya Lin',
            'email' => 'maya@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => $active,
        ]);
    }

    private function staff(): Staff
    {
        return Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Receptionist,
            'is_active' => true,
        ]);
    }

    public function test_a_staff_sign_in_is_recorded(): void
    {
        $staff = $this->staff();

        $this->post('/admin/login', [
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'staff',
            'actor_id' => $staff->id,
            'action' => 'login',
            'outcome' => 'success',
        ]);
    }

    public function test_a_failed_staff_sign_in_is_recorded_only_for_a_real_account(): void
    {
        $staff = $this->staff();

        $this->post('/admin/login', ['email' => 'nobody@example.test', 'password' => 'wrong-password-1']);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->post('/admin/login', ['email' => 'test.staff@example.test', 'password' => 'wrong-password-1']);

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'staff',
            'actor_id' => $staff->id,
            'action' => 'login',
            'outcome' => 'denied',
        ]);
    }

    public function test_a_staff_sign_out_is_recorded(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff, 'staff')->post('/admin/logout')->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'staff',
            'actor_id' => $staff->id,
            'action' => 'logout',
        ]);
    }

    public function test_a_patient_sign_in_is_recorded(): void
    {
        $patient = $this->patient();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'maya@example.test',
            'password' => 'correct-horse-battery',
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'patient',
            'actor_id' => $patient->id,
            'patient_id' => $patient->id,
            'action' => 'login',
            'outcome' => 'success',
        ]);
    }

    public function test_a_locked_patient_sign_in_is_recorded_as_denied(): void
    {
        $patient = $this->patient(active: false);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'maya@example.test',
            'password' => 'correct-horse-battery',
        ])->assertUnauthorized();

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'patient',
            'actor_id' => $patient->id,
            'action' => 'login',
            'outcome' => 'denied',
        ]);
    }

    public function test_a_patient_sign_out_is_recorded(): void
    {
        $patient = $this->patient();
        $token = $patient->createToken('mobile')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'patient',
            'actor_id' => $patient->id,
            'action' => 'logout',
        ]);
    }

    public function test_an_app_registration_is_recorded(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Maya Lin',
            'email' => 'maya@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
        ])->assertCreated();

        $patient = Patient::sole();

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'patient',
            'actor_id' => $patient->id,
            'action' => 'create',
            'resource_type' => 'Patient',
            'resource_id' => $patient->id,
        ]);
    }
}