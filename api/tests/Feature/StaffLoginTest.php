<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffLoginTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $overrides = []): Staff
    {
        return Staff::create(array_merge([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Receptionist,
            'is_active' => true,
        ], $overrides));
    }

    public function test_login_page_is_shown(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Staff sign in');
    }

    public function test_active_staff_can_sign_in(): void
    {
        $this->staff();

        $this->post('/admin/login', [
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
        ])->assertRedirect('/admin');

        $this->assertAuthenticated('staff');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->staff();

        $this->post('/admin/login', [
            'email' => 'test.staff@example.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('staff');
    }

    public function test_inactive_staff_cannot_sign_in(): void
    {
        $this->staff(['is_active' => false]);

        $this->post('/admin/login', [
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('staff');
    }

    public function test_guests_are_redirected_from_the_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }
}