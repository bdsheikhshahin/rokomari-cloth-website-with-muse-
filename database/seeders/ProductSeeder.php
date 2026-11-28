<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Lot;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $tangail = Category::where('slug', 'tangail-sharee')->firstOrFail();
        $jamdani = Category::where('slug', 'jamdani-sharee')->firstOrFail();
        $cotton = Category::where('slug', 'cotton-sharee')->firstOrFail();
        $silk = Category::where('slug', 'silk-sharee')->firstOrFail();

        $lot101 = Lot::where('lot_no', 'L-101')->firstOrFail();
        $lot102 = Lot::where('lot_no', 'L-102')->firstOrFail();

        $rows = [];

        // Tangail Sharee — shop mode, multi-stock, ৳280
        foreach ([10, 8, 15, 5, 20, 12] as $i => $qty) {
            $n = $i + 1;
            $rows[] = [
                'category_id' => $tangail->id,
                'lot_id' => null,
                'lot_no' => 'SHOP',
                'code' => sprintf('TAN-%03d', $n),
                'price' => 280,
                'cost_price' => 200,
                'stock_quantity' => $qty,
                'is_multi_stock' => 1,
                'status' => $n === 3 ? 'sold' : 'available',
                'sort_order' => $n,
            ];
        }

        // Jamdani Sharee — live lot L-101, single piece, ৳350
        for ($n = 1; $n <= 6; $n++) {
            $rows[] = [
                'category_id' => $jamdani->id,
                'lot_id' => $lot101->id,
                'lot_no' => 'L-101',
                'code' => sprintf('JAM-%03d', $n),
                'price' => 350,
                'cost_price' => 250,
                'stock_quantity' => 1,
                'is_multi_stock' => 0,
                'status' => $n === 4 ? 'sold' : 'available',
                'sort_order' => $n,
            ];
        }

        // Cotton Sharee — live lot L-102, single piece, ৳350
        for ($n = 1; $n <= 6; $n++) {
            $rows[] = [
                'category_id' => $cotton->id,
                'lot_id' => $lot102->id,
                'lot_no' => 'L-102',
                'code' => sprintf('COT-%03d', $n),
                'price' => 350,
                'cost_price' => 250,
                'stock_quantity' => 1,
                'is_multi_stock' => 0,
                'status' => $n === 2 ? 'sold' : 'available',
                'sort_order' => $n,
            ];
        }

        // Silk Sharee — shop mode, multi-stock, ৳350
        foreach ([6, 10, 5, 18, 9, 14] as $i => $qty) {
            $n = $i + 1;
            $rows[] = [
                'category_id' => $silk->id,
                'lot_id' => null,
                'lot_no' => 'SHOP',
                'code' => sprintf('SIL-%03d', $n),
                'price' => 350,
                'cost_price' => 260,
                'stock_quantity' => $qty,
                'is_multi_stock' => 1,
                'status' => 'available',
                'sort_order' => $n,
            ];
        }

        foreach ($rows as $i => $data) {
            // Placeholder image paths only — no binary files are created.
            $data['image_path'] = 'images/demo-' . (($i % 6) + 1) . '.jpg';

            $product = Product::updateOrCreate(
                ['category_id' => $data['category_id'], 'code' => $data['code']],
                $data
            );

            $product->images()->updateOrCreate(
                ['sort_order' => 0],
                ['path' => $data['image_path']]
            );
        }
    }
}
