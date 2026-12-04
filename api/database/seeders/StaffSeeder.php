<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Staff;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    /**
     * Demo staff for LOCAL DEVELOPMENT ONLY. Fictional people, shared demo
     * password. Never reuse these credentials anywhere real.
     */
    public function run(): void
    {
        $password = 'admin123';

        $accounts = [
            ['Receptionist', 'Receptionist@mail.com', Role::Receptionist],
            ['Clinician', 'Clinician@mail.com', Role::Clinician],
            ['Administrator', 'Administrator@mail.com', Role::Administrator],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            Staff::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => $password, 'role' => $role, 'is_active' => true],
            );
        }
    }
}