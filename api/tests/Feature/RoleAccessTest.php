<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function matrix(): array
    {
        return [
            'receptionist: patients' => [Role::Receptionist, '/admin/patients', 200],
            'receptionist: clinical records' => [Role::Receptionist, '/admin/clinical-records', 403],
            'receptionist: staff accounts' => [Role::Receptionist, '/admin/staff', 403],
            'receptionist: audit log' => [Role::Receptionist, '/admin/audit', 403],

            'clinician: patients' => [Role::Clinician, '/admin/patients', 200],
            'clinician: clinical records' => [Role::Clinician, '/admin/clinical-records', 200],
            'clinician: staff accounts' => [Role::Clinician, '/admin/staff', 403],
            'clinician: audit log' => [Role::Clinician, '/admin/audit', 403],

            'administrator: patients' => [Role::Administrator, '/admin/patients', 200],
            'administrator: clinical records' => [Role::Administrator, '/admin/clinical-records', 403],
            'administrator: staff accounts' => [Role::Administrator, '/admin/staff', 200],
            'administrator: audit log' => [Role::Administrator, '/admin/audit', 200],
        ];
    }

    #[DataProvider('matrix')]
    public function test_role_permissions(Role $role, string $path, int $expected): void
    {
        $staff = Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => $role,
            'is_active' => true,
        ]);

        $this->actingAs($staff, 'staff')->get($path)->assertStatus($expected);
    }

    #[DataProvider('matrix')]
    public function test_guests_are_sent_to_login(Role $role, string $path, int $expected): void
    {
        $this->get($path)->assertRedirect('/admin/login');
    }

    public function test_deactivated_staff_lose_access_immediately(): void
    {
        $staff = Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Administrator,
            'is_active' => false,
        ]);

        $this->actingAs($staff, 'staff')->get('/admin/staff')->assertStatus(403);
    }
}