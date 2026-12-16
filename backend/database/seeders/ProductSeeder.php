<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $products = [
            [
                'product_code' => 'PRD-0001',
                'category' => 'Kebaya',
                'name' => 'Kebaya Rose Gold Premium',
                'description' => 'Kebaya brokat rose gold dengan payet mewah',
                'color' => 'Rose Gold', 'size' => 'M', 'material' => 'Brokat',
                'rental_price' => 500000, 'deposit' => 500000, 'late_fee_per_day' => 50000, 'purchase_price' => 2500000,
                'photo_url' => 'https://images.unsplash.com/photo-1754925434445-fc9bb09ea8ff?crop=entropy&cs=srgb&fm=jpg&q=85&w=800',
            ],
            [
                'product_code' => 'PRD-0002',
                'category' => 'Kebaya',
                'name' => 'Kebaya Pink Silk Elegant',
                'description' => 'Kebaya sutra pink lembut elegan',
                'color' => 'Pink', 'size' => 'S', 'material' => 'Sutra',
                'rental_price' => 450000, 'deposit' => 400000, 'late_fee_per_day' => 40000, 'purchase_price' => 2000000,
                'photo_url' => 'https://images.unsplash.com/photo-1779619023802-88e243982ed0?crop=entropy&cs=srgb&fm=jpg&q=85&w=800',
            ],
            [
                'product_code' => 'PRD-0003',
                'category' => 'Dress',
                'name' => 'Gaun Bridal Gold',
                'description' => 'Gaun pengantin warna emas',
                'color' => 'Gold', 'size' => 'L', 'material' => 'Satin',
                'rental_price' => 750000, 'deposit' => 750000, 'late_fee_per_day' => 75000, 'purchase_price' => 5000000,
                'photo_url' => 'https://images.unsplash.com/photo-1779619011908-cc586d6b1191?crop=entropy&cs=srgb&fm=jpg&q=85&w=800',
            ],
            [
                'product_code' => 'PRD-0004',
                'category' => 'Kebaya',
                'name' => 'Kebaya Modern Lavender',
                'description' => 'Kebaya modern warna lavender',
                'color' => 'Lavender', 'size' => 'M', 'material' => 'Tile',
                'rental_price' => 400000, 'deposit' => 350000, 'late_fee_per_day' => 40000, 'purchase_price' => 1800000,
                'photo_url' => 'https://images.unsplash.com/photo-1673185478488-5c8b3be8d53d?crop=entropy&cs=srgb&fm=jpg&q=85&w=800',
            ],
            [
                'product_code' => 'PRD-0005',
                'category' => 'Set',
                'name' => 'Kebaya Klasik Biru',
                'description' => 'Set kebaya klasik warna biru dengan kain batik',
                'color' => 'Biru', 'size' => 'L', 'material' => 'Brokat',
                'rental_price' => 550000, 'deposit' => 500000, 'late_fee_per_day' => 55000, 'purchase_price' => 2800000,
                'photo_url' => 'https://images.unsplash.com/photo-1580308388075-738727692cdb?crop=entropy&cs=srgb&fm=jpg&q=85&w=800',
            ],
        ];

        foreach ($products as $product) {
            $category = Category::firstWhere('name', $product['category']);
            unset($product['category']);

            Product::firstOrCreate(
                ['product_code' => $product['product_code']],
                array_merge($product, ['category_id' => $category?->id])
            );
        }
    }
}
