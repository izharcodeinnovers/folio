<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductVariant> */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        $product = Product::factory()->create();

        return ['store_id' => $product->store_id, 'product_id' => $product->id, 'sku' => fake()->unique()->bothify('SKU-####-????'), 'name' => 'Default', 'price_minor' => 1000, 'weight_grams' => 500, 'on_hand' => 10, 'reserved' => 0];
    }
}
