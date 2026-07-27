<?php

namespace Database\Seeders;

use App\Shared\Models\Person;
use App\Shared\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Check if admin user already exists to prevent duplicates
        if (User::where('email', 'admin@academia.local')->exists()) {
            $this->command->info('Admin user already exists. Skipping AdminSeeder.');
            return;
        }

        $person = Person::create([
            'first_name' => 'Admin',
            'last_name' => 'Sistema',
            'ci' => '00000000',
            'phone' => '+584120000000',
            'birth_date' => '1990-01-01',
            'gender' => 'O',
            'is_active' => true,
        ]);

        User::create([
            'person_id' => $person->id,
            'email' => 'admin@academia.local',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
            'can_login' => true,
            'can_force_close_cash' => true,
            'can_approve_discounts' => true,
        ]);
    }
}
