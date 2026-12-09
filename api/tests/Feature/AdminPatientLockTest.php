<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPatientLockTest extends TestCase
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

    private function login()
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => 'maya@example.test',
            'password' => 'correct-horse-battery',
        ]);
    }

    public function test_locking_signs_the_patient_out_and_blocks_sign_in(): void
    {
        $patient = $this->patient();
        $token = $patient->createToken('mobile')->plainTextToken;
        $this->signInStaff(Role::Receptionist);

        $this->post('/admin/patients/'.$patient->id.'/lock')->assertRedirect();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/Patient/me')->assertUnauthorized();
        $this->login()->assertUnauthorized();
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'patient_id' => $patient->id]);
    }

    public function test_unlocking_allows_sign_in_again(): void
    {
        $patient = $this->patient(active: false);
        $this->signInStaff(Role::Administrator);

        $this->post('/admin/patients/'.$patient->id.'/unlock')->assertRedirect();

        $this->login()->assertOk();
    }

    public function test_a_clinician_cannot_lock_an_account(): void
    {
        $patient = $this->patient();
        $this->signInStaff(Role::Clinician);

        $this->post('/admin/patients/'.$patient->id.'/lock')->assertForbidden();

        $this->assertTrue($patient->fresh()->is_active);
    }
}