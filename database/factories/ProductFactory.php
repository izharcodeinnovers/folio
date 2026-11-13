<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return ['store_id' => Store::factory(), 'name' => fake()->words(3, true), 'slug' => fake()->unique()->slug(), 'type' => 'physical', 'status' => 'published'];
    }
}
