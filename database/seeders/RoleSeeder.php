<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'admin', 'description' => 'Administrador del sistema'],
            ['name' => 'receptionist', 'description' => 'Recepcionista / Cajero'],
            ['name' => 'professor_with_access', 'description' => 'Profesor con acceso al sistema'],
            ['name' => 'attendance_only', 'description' => 'Solo asistencia'],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['name' => $role['name']],
                array_merge($role, [
                    'description' => $role['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
