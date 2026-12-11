<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // First branch: the old office location from .env (the migration already creates it)
        $main = Branch::firstOrCreate(['name' => 'Main Office'], [
            'latitude' => (float) config('attendance.geofence.latitude', 0),
            'longitude' => (float) config('attendance.geofence.longitude', 0),
            'radius_meters' => (int) config('attendance.geofence.radius', 100),
        ]);

                $adminPassword = (string) config('attendance.admin_password');

        // In production the admin password must be set in .env and must not be the default
        if (app()->isProduction() && ($adminPassword === '' || $adminPassword === 'Change@123' || strlen($adminPassword) < 12)) {
            throw new \RuntimeException('Set a strong ADMIN_PASSWORD (12+ characters, not Change@123) in .env before seeding in production.');
        }
        $adminPassword = $adminPassword !== '' ? $adminPassword : 'Change@123';

        $users = [
            ['name' => 'Admin User', 'username' => 'admin', 'password' => $adminPassword, 'department' => 'Administration', 'role' => Role::Admin, 'bid' => $main->id],
        ];

        // Demo accounts only in development
        if (! app()->isProduction()) {
            // Second company: replace the coordinates with Company B's real office location
            $second = Branch::firstOrCreate(['name' => 'Company B'], [
                'latitude' => 33.7000,
                'longitude' => 73.0600,
                'radius_meters' => 100,
            ]);

            $users = array_merge($users, [
                ['name' => 'Ali Khan', 'username' => 'ali', 'password' => '11223344', 'department' => 'Sales', 'role' => Role::Employee, 'bid' => $main->id],
                ['name' => 'Bilal Raza', 'username' => 'bilal', 'password' => '22334455', 'department' => 'Support', 'role' => Role::Employee, 'bid' => $main->id],
                ['name' => 'Samim Khan', 'username' => 'samim', 'password' => '787878', 'department' => 'Marketing', 'role' => Role::Employee, 'bid' => $main->id],
                ['name' => 'Yousef Malik', 'username' => 'yousef', 'password' => '33445566', 'department' => 'Sales', 'role' => Role::Employee, 'bid' => $main->id],

                ['name' => 'B Admin', 'username' => 'b.admin', 'password' => $adminPassword, 'department' => 'Administration', 'role' => Role::Admin, 'bid' => $second->id],
                ['name' => 'B Employee', 'username' => 'b.ali', 'password' => '44556677', 'department' => 'Sales', 'role' => Role::Employee, 'bid' => $second->id],
            ]);
        }

        foreach ($users as $user) {
            // Existing users are not touched again, so running the seeder twice is safe
            Employee::firstOrCreate(['username' => $user['username']], $user);
        }
    }
}