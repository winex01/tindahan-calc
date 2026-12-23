<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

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
        return [
            'category_id' => CategoryFactory::new(),
            'name' => ucwords(fake()->words(2, true)),
            'price' => fake()->numberBetween(5, 150),
            'stock' => fake()->numberBetween(0, 50),
            'is_active' => true,
        ];
    }
}
