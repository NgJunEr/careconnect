<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AuditViewerTest extends TestCase
{
    use RefreshDatabase;

    private Staff $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Staff::create([
            'name' => 'Test Admin',
            'email' => 'test.admin@example.test',
            'password' => 'correct-horse-battery',
            'role' => Role::Administrator,
            'is_active' => true,
        ]);
    }

    private function entry(string $action, int $appointmentId, int $patientId): void
    {
        AuditLog::record($this->admin, $action, 'Appointment', $appointmentId, $patientId);
    }

    /** Opens the viewer and returns the appointment ids it lists. */
    private function listed(string $query = ''): array
    {
        return $this->actingAs($this->admin, 'staff')
            ->get('/admin/audit'.$query)
            ->assertOk()
            ->viewData('entries')
            ->getCollection()
            ->where('resource_type', 'Appointment')
            ->pluck('resource_id')
            ->all();
    }

    public function test_entries_are_listed_newest_first(): void
    {
        $this->entry('read', 1, 10);
        $this->entry('update', 2, 20);

        $this->assertEquals([2, 1], $this->listed());
    }

    public function test_entries_can_be_filtered_by_patient_and_action(): void
    {
        $this->entry('read', 1, 10);
        $this->entry('update', 2, 10);
        $this->entry('update', 3, 20);

        $this->assertEquals([2], $this->listed('?patient_id=10&action=update'));
    }

    public function test_the_date_filter_uses_the_clinic_day(): void
    {
        // 17:00 UTC on 10 January is 01:00 on 11 January in Malaysia.
        $this->travelTo(Carbon::parse('2026-01-10 17:00', 'UTC'));
        $this->entry('read', 1, 10);
        $this->travelBack();

        $this->assertEquals([1], $this->listed('?date=2026-01-11'));
        $this->assertEquals([], $this->listed('?date=2026-01-10'));
    }

    public function test_viewing_the_log_is_recorded(): void
    {
        $this->listed();

        $this->assertDatabaseHas('audit_logs', [
            'actor_role' => 'administrator',
            'action' => 'read',
            'resource_type' => 'AuditLog',
        ]);
    }
}