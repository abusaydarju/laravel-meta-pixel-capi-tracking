<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Fake demo products only — no real catalogue, prices or customers. */
    public function run(): void
    {
        foreach ([
            ['sku' => 'DEMO-HOODIE-001', 'name' => 'Premium Winter Hoodie', 'category' => 'Fashion', 'price' => 850],
            ['sku' => 'DEMO-SHOE-002', 'name' => 'Running Sneakers', 'category' => 'Footwear', 'price' => 2490],
            ['sku' => 'DEMO-WATCH-003', 'name' => 'Minimal Wall Clock', 'category' => 'Home', 'price' => 1680],
            ['sku' => 'DEMO-BAG-004', 'name' => 'Everyday Tote Bag', 'category' => 'Fashion', 'price' => 599],
        ] as $product) {
            Product::updateOrCreate(['sku' => $product['sku']], $product);
        }
    }
}
