<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Lot;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Tangail Sharee', 'slug' => 'tangail-sharee', 'code_prefix' => 'TAN', 'mode' => 'shop', 'sort_order' => 1],
            ['name' => 'Jamdani Sharee', 'slug' => 'jamdani-sharee', 'code_prefix' => 'JAM', 'mode' => 'live', 'sort_order' => 2],
            ['name' => 'Cotton Sharee', 'slug' => 'cotton-sharee', 'code_prefix' => 'COT', 'mode' => 'live', 'sort_order' => 3],
            ['name' => 'Silk Sharee', 'slug' => 'silk-sharee', 'code_prefix' => 'SIL', 'mode' => 'shop', 'sort_order' => 4],
        ];

        foreach ($categories as $data) {
            Category::updateOrCreate(['slug' => $data['slug']], $data);
        }

        $jamdani = Category::where('slug', 'jamdani-sharee')->firstOrFail();
        $cotton = Category::where('slug', 'cotton-sharee')->firstOrFail();

        Lot::updateOrCreate(
            ['lot_no' => 'L-101'],
            ['category_id' => $jamdani->id, 'status' => 'published', 'published_at' => now()]
        );

        Lot::updateOrCreate(
            ['lot_no' => 'L-102'],
            ['category_id' => $cotton->id, 'status' => 'published', 'published_at' => now()]
        );

        Lot::updateOrCreate(
            ['lot_no' => 'L-103'],
            ['category_id' => $jamdani->id, 'status' => 'draft', 'published_at' => null]
        );
    }
}
