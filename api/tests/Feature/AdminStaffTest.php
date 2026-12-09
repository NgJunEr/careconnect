<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    private function staff(Role $role, string $email = 'test.staff@example.test'): Staff
    {
        return Staff::create([
            'name' => 'Test Staff',
            'email' => $email,
            'password' => 'correct-horse-battery',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function signInAdministrator(): Staff
    {
        $admin = $this->staff(Role::Administrator, 'admin@example.test');
        $this->actingAs($admin, 'staff');

        return $admin;
    }

    private function newStaff(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Nina Park',
            'email' => 'nina.park@example.test',
            'role' => 'receptionist',
            'password' => 'temporary-password-1',
        ], $overrides);
    }

    public function test_an_administrator_can_add_staff(): void
    {
        $admin = $this->signInAdministrator();

        $this->post('/admin/staff', $this->newStaff())->assertRedirect('/admin/staff');

        $nina = Staff::where('email', 'nina.park@example.test')->sole();
        $this->assertSame(Role::Receptionist, $nina->role);
        $this->assertTrue($nina->is_active);
        $this->assertTrue(Hash::check('temporary-password-1', $nina->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'resource_type' => 'Staff',
            'actor_id' => $admin->id,
            'actor_type' => 'staff',
        ]);

        $this->get('/admin/staff')->assertOk()->assertSee('Nina Park');
    }

    public function test_new_staff_need_valid_details(): void
    {
        $this->signInAdministrator();

        $this->post('/admin/staff', $this->newStaff(['password' => 'short']))->assertSessionHasErrors('password');
        $this->post('/admin/staff', $this->newStaff(['role' => 'owner']))->assertSessionHasErrors('role');
        $this->post('/admin/staff', $this->newStaff(['email' => 'admin@example.test']))->assertSessionHasErrors('email');

        $this->assertDatabaseCount('staff', 1);
    }

    public static function nonAdministrators(): array
    {
        return [
            'receptionist' => [Role::Receptionist],
            'clinician' => [Role::Clinician],
        ];
    }

    #[DataProvider('nonAdministrators')]
    public function test_other_roles_cannot_manage_staff(Role $role): void
    {
        $this->actingAs($this->staff($role), 'staff');

        $this->post('/admin/staff', $this->newStaff())->assertForbidden();

        $this->assertDatabaseCount('staff', 1);
    }

    public function test_an_administrator_can_change_a_role(): void
    {
        $this->signInAdministrator();
        $nina = $this->staff(Role::Receptionist, 'nina@example.test');

        $this->post("/admin/staff/{$nina->id}/role", ['role' => 'clinician'])->assertRedirect('/admin/staff');

        $this->assertSame(Role::Clinician, $nina->fresh()->role);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'resource_type' => 'Staff', 'resource_id' => $nina->id]);
    }

    public function test_an_administrator_cannot_lock_themselves_out(): void
    {
        $admin = $this->signInAdministrator();

        $this->post("/admin/staff/{$admin->id}/role", ['role' => 'clinician'])->assertSessionHasErrors('staff');
        $this->post("/admin/staff/{$admin->id}/deactivate")->assertSessionHasErrors('staff');

        $admin = $admin->fresh();
        $this->assertSame(Role::Administrator, $admin->role);
        $this->assertTrue($admin->is_active);
    }

    public function test_deactivated_staff_lose_access_and_can_be_reactivated(): void
    {
        $this->signInAdministrator();
        $nina = $this->staff(Role::Receptionist, 'nina@example.test');

        $this->post("/admin/staff/{$nina->id}/deactivate")->assertRedirect('/admin/staff');

        $this->assertFalse($nina->fresh()->is_active);
        $this->app['auth']->forgetGuards();
        $this->actingAs($nina->fresh(), 'staff')->get('/admin/patients')->assertForbidden();

        $this->actingAs(Staff::where('email', 'admin@example.test')->sole(), 'staff');
        $this->post("/admin/staff/{$nina->id}/activate")->assertRedirect('/admin/staff');

        $this->assertTrue($nina->fresh()->is_active);
    }
}