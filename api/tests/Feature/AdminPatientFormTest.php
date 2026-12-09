<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPatientFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Receptionist,
            'is_active' => true,
        ]), 'staff');
    }

    private function details(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Maya Lin',
            'email' => 'maya@example.test',
            'phone' => '012-345 6789',
            'date_of_birth' => '1989-04-14',
        ], $overrides);
    }

    public function test_the_register_and_edit_pages_open(): void
    {
        $patient = Patient::create($this->details(['password' => 'correct-horse-battery']));

        $this->get('/admin/patients/create')->assertOk()->assertSee('Temporary password');
        $this->get('/admin/patients/'.$patient->id.'/edit')->assertOk()->assertDontSee('Temporary password');
    }

    public function test_a_registered_patient_can_sign_in_to_the_app(): void
    {
        $this->post('/admin/patients', $this->details(['password' => 'temporary-pass-123']))
            ->assertSessionHasNoErrors();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'maya@example.test',
            'password' => 'temporary-pass-123',
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'resource_type' => 'Patient']);
    }

    public function test_a_duplicate_email_and_short_password_are_rejected(): void
    {
        Patient::create($this->details(['password' => 'correct-horse-battery']));

        $this->post('/admin/patients', $this->details(['password' => 'short']))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertSame(1, Patient::count());
    }

    public function test_editing_changes_details_but_not_the_password(): void
    {
        $patient = Patient::create($this->details(['password' => 'correct-horse-battery']));
        $hash = $patient->password;

        $this->put('/admin/patients/'.$patient->id, $this->details([
            'name' => 'Maya Tan',
            'password' => 'attempted-change-123',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Maya Tan', $patient->fresh()->name);
        $this->assertSame($hash, $patient->fresh()->password);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'patient_id' => $patient->id]);
    }
}