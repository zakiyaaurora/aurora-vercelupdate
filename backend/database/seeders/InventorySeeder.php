<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\Product;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $units = [
            ['product_code' => 'PRD-0001', 'count' => 3, 'location' => 'Rak A'],
            ['product_code' => 'PRD-0002', 'count' => 3, 'location' => 'Rak A'],
            ['product_code' => 'PRD-0003', 'count' => 2, 'location' => 'Rak B'],
            ['product_code' => 'PRD-0004', 'count' => 2, 'location' => 'Rak B'],
            ['product_code' => 'PRD-0005', 'count' => 2, 'location' => 'Rak B'],
        ];

        foreach ($units as $unit) {
            $product = Product::firstWhere('product_code', $unit['product_code']);

            if (! $product) {
                continue;
            }

            for ($n = 1; $n <= $unit['count']; $n++) {
                InventoryItem::firstOrCreate(
                    ['sku' => $unit['product_code'].'-U'.$n],
                    [
                        'product_id' => $product->id,
                        'condition' => 'GOOD',
                        'status' => 'AVAILABLE',
                        'location' => $unit['location'],
                    ]
                );
            }
        }
    }
}
