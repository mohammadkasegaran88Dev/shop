<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'الکترونیک', 'slug' => 'Electronics'],
            ['name' => 'پوشاک', 'slug' => 'Clothes'],
            ['name' => 'خانه و آشپزخانه', 'slug' => 'home-kitchen'],
        ];
        foreach ($categories as $cat) {
            Category::create($cat);
        }
    }
}
