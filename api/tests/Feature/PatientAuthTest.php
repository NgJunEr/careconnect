<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientAuthTest extends TestCase
{
    use RefreshDatabase;

    private function patient(array $overrides = []): Patient
    {
        return Patient::create(array_merge([
            'name' => 'Maya Lin',
            'email' => 'maya.lin@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
            'is_active' => true,
        ], $overrides));
    }

    private function token(): string
    {
        $this->patient();

        return $this->postJson('/api/v1/auth/login', [
            'email' => 'maya.lin@example.test',
            'password' => 'correct-horse-battery',
        ])->assertOk()->json('token');
    }

    public function test_patient_can_register(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Maya Lin',
            'email' => 'maya.lin@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'correct-horse-battery',
        ])->assertCreated()->assertJsonStructure(['token']);

        $this->assertDatabaseHas('patients', ['email' => 'maya.lin@example.test']);
        $this->assertNotSame('correct-horse-battery', Patient::first()->password);
    }

    public function test_register_rejects_short_password(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Maya Lin',
            'email' => 'maya.lin@example.test',
            'date_of_birth' => '1989-04-14',
            'password' => 'short',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_register_rejects_duplicate_email(): void
    {
        $this->patient();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Someone Else',
            'email' => 'maya.lin@example.test',
            'date_of_birth' => '1990-01-01',
            'password' => 'correct-horse-battery',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_patient_can_log_in(): void
    {
        $this->patient();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'maya.lin@example.test',
            'password' => 'correct-horse-battery',
        ])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->patient();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'maya.lin@example.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    public function test_locked_patient_cannot_log_in(): void
    {
        $this->patient(['is_active' => false]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'maya.lin@example.test',
            'password' => 'correct-horse-battery',
        ])->assertUnauthorized();
    }

    public function test_profile_requires_a_token(): void
    {
        $this->getJson('/api/v1/Patient/me')->assertUnauthorized();
    }

    public function test_profile_is_returned_as_a_fhir_patient(): void
    {
        $token = $this->token();

        $this->withToken($token)->getJson('/api/v1/Patient/me')
            ->assertOk()
            ->assertJsonPath('resourceType', 'Patient')
            ->assertJsonPath('name.0.text', 'Maya Lin')
            ->assertJsonPath('birthDate', '1989-04-14')
            ->assertJsonMissingPath('password');
    }

    public function test_logout_revokes_the_token(): void
    {
        $token = $this->token();

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

        // Forget the cached guard so the next request is evaluated from scratch.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/Patient/me')->assertUnauthorized();
    }

    public function test_a_staff_session_is_not_a_patient(): void
    {
        $staff = Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Administrator,
            'is_active' => true,
        ]);

        $this->actingAs($staff, 'staff')->getJson('/api/v1/Patient/me')->assertUnauthorized();
    }

    public function test_a_patient_token_cannot_open_the_admin_panel(): void
    {
        $token = $this->token();

        $this->withToken($token)->get('/admin')->assertRedirect('/admin/login');
    }
}