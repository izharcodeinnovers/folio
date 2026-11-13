<?php

namespace Database\Factories;

use App\Models\StoreType;
use App\Services\StoreFeatures;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StoreType> */
class StoreTypeFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->words(2, true), 'slug' => fake()->unique()->slug(), 'description' => fake()->sentence(), 'icon' => 'bag', 'is_active' => true, 'sort_order' => 0, 'features' => array_fill_keys(StoreFeatures::MODULES, true)];
    }
}
