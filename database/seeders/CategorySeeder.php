<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Accesorios', 'description' => 'Artículos varios para natación', 'sort_order' => 1],
            ['name' => 'Nutrición', 'description' => 'Suplementos y bebidas deportivas', 'sort_order' => 2],
            ['name' => 'Equipamiento', 'description' => 'Gafas, gorros, tablas, etc.', 'sort_order' => 3],
            ['name' => 'Ropa', 'description' => 'Trajes de baño, rebajas, etc.', 'sort_order' => 4],
        ];

        foreach ($categories as $category) {
            DB::table('store_categories')->updateOrInsert(
                ['name' => $category['name']], // Unique key to check existence
                array_merge($category, [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
