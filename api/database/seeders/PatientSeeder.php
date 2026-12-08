<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PatientSeeder extends Seeder
{
    /**
     * Demo patient for LOCAL DEVELOPMENT ONLY. Fictional person, shared demo password.
     */
    public function run(): void
    {
        $maya = Patient::updateOrCreate(
            ['email' => 'maya.lin@careconnect.clinic'],
            [
                'name' => 'Maya Lin',
                'phone' => '(555) 234-8910',
                'date_of_birth' => '1989-04-14',
                'password' => 'correct-horse-battery',
                'is_active' => true,
            ],
        );

        $clinician = Staff::where('role', Role::Clinician->value)->first();
        $tz = 'Asia/Kuala_Lumpur';

        // Re-seeding resets this patient's demo appointments.
        Appointment::where('patient_id', $maya->id)->delete();

        // Booked: tomorrow 10:30 clinic time.
        $booked = Carbon::tomorrow($tz)->setTime(10, 30)->utc();
        Appointment::create([
            'patient_id' => $maya->id,
            'practitioner_id' => $clinician?->id,
            'status' => AppointmentStatus::Booked,
            'requested_start' => $booked,
            'start_at' => $booked,
            'reason' => 'Annual wellness check',
        ]);

        // Pending: in 5 days at 14:00 clinic time, waiting for staff.
        Appointment::create([
            'patient_id' => $maya->id,
            'practitioner_id' => $clinician?->id,
            'status' => AppointmentStatus::Proposed,
            'requested_start' => Carbon::now($tz)->addDays(5)->setTime(14, 0)->utc(),
            'reason' => 'Blood pressure review',
        ]);

        // Past visit.
        $past = Carbon::now($tz)->subDays(30)->setTime(9, 30)->utc();
        Appointment::create([
            'patient_id' => $maya->id,
            'practitioner_id' => $clinician?->id,
            'status' => AppointmentStatus::Fulfilled,
            'requested_start' => $past,
            'start_at' => $past,
            'reason' => 'Flu vaccination',
        ]);
    }
}