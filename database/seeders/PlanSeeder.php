<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['name' => 'Mensual Regular', 'type' => 'monthly', 'subtype' => 'monthly', 'price' => 30.00, 'duration_days' => 30, 'description' => 'Clases regulares mensuales'],
            ['name' => 'Trimestral', 'type' => 'quarterly', 'subtype' => 'quarterly', 'price' => 80.00, 'duration_days' => 90, 'description' => 'Clases regulares trimestrales'],
            ['name' => 'Semestral', 'type' => 'semester', 'subtype' => 'semester', 'price' => 150.00, 'duration_days' => 180, 'description' => 'Clases regulares semestrales'],
            ['name' => 'Intensivo', 'type' => 'monthly', 'subtype' => 'intensive', 'price' => 50.00, 'duration_days' => 30, 'description' => 'Clases intensivas diarias'],
            ['name' => 'Verano', 'type' => 'monthly', 'subtype' => 'summer', 'price' => 40.00, 'duration_days' => 30, 'description' => 'Programa de verano'],
            ['name' => 'Privado', 'type' => 'monthly', 'subtype' => 'private', 'price' => 60.00, 'duration_days' => 30, 'description' => 'Clases privadas 1 a 1'],
            ['name' => 'Terapéutico', 'type' => 'monthly', 'subtype' => 'therapeutic', 'price' => 55.00, 'duration_days' => 30, 'description' => 'Natación terapéutica'],
        ];

        foreach ($plans as $plan) {
            DB::table('academic_plans')->updateOrInsert(
                ['name' => $plan['name']], // Unique key to check existence
                array_merge($plan, [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
