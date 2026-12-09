<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function staff(bool $mustChange = true): Staff
    {
        return Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'temporary-password-1',
            'role' => Role::Receptionist,
            'is_active' => true,
            'must_change_password' => $mustChange,
        ]);
    }

    private function change(array $overrides = []): array
    {
        return array_merge([
            'current_password' => 'temporary-password-1',
            'password' => 'my-own-new-password',
            'password_confirmation' => 'my-own-new-password',
        ], $overrides);
    }

    public function test_staff_with_a_temporary_password_can_only_change_it_or_sign_out(): void
    {
        $this->actingAs($this->staff(), 'staff');

        $this->get('/admin')->assertRedirect('/admin/password');
        $this->get('/admin/patients')->assertRedirect('/admin/password');
        $this->get('/admin/password')->assertOk()->assertSee('Change password');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
    }

    public function test_the_current_password_must_be_right(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff, 'staff');

        $this->put('/admin/password', $this->change(['current_password' => 'not-the-password']))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue($staff->fresh()->must_change_password);
    }

    public function test_the_new_password_must_be_strong_different_and_confirmed(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff, 'staff');

        $this->put('/admin/password', $this->change(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');
        $this->put('/admin/password', $this->change([
            'password' => 'temporary-password-1',
            'password_confirmation' => 'temporary-password-1',
        ]))->assertSessionHasErrors('password');
        $this->put('/admin/password', $this->change(['password_confirmation' => 'something-else-entirely']))
            ->assertSessionHasErrors('password');

        $this->assertTrue($staff->fresh()->must_change_password);
    }

    public function test_changing_the_password_unlocks_the_panel(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff, 'staff');

        $this->put('/admin/password', $this->change())->assertRedirect('/admin');

        $staff = $staff->fresh();
        $this->assertFalse($staff->must_change_password);
        $this->assertTrue(Hash::check('my-own-new-password', $staff->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'resource_type' => 'Staff',
            'resource_id' => $staff->id,
        ]);

        $this->get('/admin/patients')->assertOk();
    }

    public function test_staff_added_by_an_administrator_must_change_their_password(): void
    {
        $admin = Staff::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Administrator,
            'is_active' => true,
        ]);
        $this->actingAs($admin, 'staff');

        $this->post('/admin/staff', [
            'name' => 'Nina Park',
            'email' => 'nina.park@example.test',
            'role' => 'receptionist',
            'password' => 'temporary-password-1',
        ])->assertRedirect();

        $this->assertTrue(Staff::where('email', 'nina.park@example.test')->sole()->must_change_password);

        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => 'nina.park@example.test', 'password' => 'temporary-password-1']);

        $this->get('/admin/patients')->assertRedirect('/admin/password');
    }
}