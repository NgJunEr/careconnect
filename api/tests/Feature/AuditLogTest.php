<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function entry(): AuditLog
    {
        $staff = Staff::create([
            'name' => 'Test Staff',
            'email' => 'test.staff@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Receptionist,
            'is_active' => true,
        ]);

        return AuditLog::record($staff, 'update', 'Appointment', 5, 1);
    }

    public function test_an_entry_records_who_did_what(): void
    {
        $this->entry();

        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'staff',
            'actor_role' => 'receptionist',
            'action' => 'update',
            'resource_type' => 'Appointment',
            'resource_id' => 5,
            'patient_id' => 1,
            'outcome' => 'success',
        ]);
    }

    public function test_an_entry_cannot_be_changed(): void
    {
        $this->expectException(LogicException::class);

        $this->entry()->update(['action' => 'read']);
    }

    public function test_an_entry_cannot_be_deleted(): void
    {
        $this->expectException(LogicException::class);

        $this->entry()->delete();
    }
}