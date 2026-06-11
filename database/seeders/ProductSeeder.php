<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoryIds = Category::pluck('id');
        Product::factory()->count(50)->make()->each(function ($product) use ($categoryIds) {

            $product->category_id = $categoryIds->random();
            $product->save();


        });
    }
}
