<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(3, true);
        return [
            'name' => $name,
            'slug' => Str::slug($name) . '-' . fake()->unique()->numberBetween(1, 9999),
            'description' => fake()->paragraphs(2, true),
            'price' => fake()->randomFloat(2, 50000, 5000000),
            'compare_price' => fake()->optional(0.4)->randomFloat(2, 5000000, 8000000),
            'stock' => fake()->numberBetween(0, 200),
            'sku' => fake()->unique()->bothify('SKU-####-???'),
            'status' => fake()->randomElement(['active', 'active', 'active', 'inactive', 'draft']),
        ];
    }
}
