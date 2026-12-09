<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPatientTest extends TestCase
{
    use RefreshDatabase;

    private function signInStaff(Role $role = Role::Receptionist): void
    {
        $this->actingAs(Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => $role,
            'is_active' => true,
        ]), 'staff');
    }

    private function patient(string $name, string $email): Patient
    {
        return Patient::create([
            'name' => $name,
            'email' => $email,
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ]);
    }

    public function test_staff_can_list_patients(): void
    {
        $this->patient('Maya Lin', 'maya@example.test');
        $this->signInStaff();

        $this->get('/admin/patients')->assertOk()->assertSee('Maya Lin');
    }

    public function test_search_shows_only_matching_patients(): void
    {
        $this->patient('Maya Lin', 'maya@example.test');
        $this->patient('Omar Hassan', 'omar@example.test');
        $this->signInStaff();

        $this->post('/admin/patients/search', ['term' => 'maya'])
            ->assertOk()
            ->assertSee('Maya Lin')
            ->assertDontSee('Omar Hassan');
    }

    public function test_viewing_a_patient_is_recorded(): void
    {
        $patient = $this->patient('Maya Lin', 'maya@example.test');
        $this->signInStaff();

        $this->get('/admin/patients/'.$patient->id)->assertOk()->assertSee('maya@example.test');

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'staff',
            'action' => 'read',
            'resource_type' => 'Patient',
            'patient_id' => $patient->id,
        ]);
    }

    public function test_guests_cannot_search_patients(): void
    {
        $this->post('/admin/patients/search', ['term' => 'maya'])->assertRedirect('/admin/login');
    }
}