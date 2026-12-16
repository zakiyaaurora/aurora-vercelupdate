<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Kebaya', 'description' => 'Kebaya tradisional & modern'],
            ['name' => 'Dress', 'description' => 'Gaun & dress pesta'],
            ['name' => 'Set', 'description' => 'Set kebaya lengkap'],
            ['name' => 'Hijab', 'description' => 'Hijab & kerudung'],
            ['name' => 'Aksesoris', 'description' => 'Aksesoris pelengkap'],
            ['name' => 'Selendang', 'description' => 'Selendang & shawl'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['name' => $category['name']], $category);
        }
    }
}
