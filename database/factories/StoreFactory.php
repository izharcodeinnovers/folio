<?php

namespace Database\Factories;

use App\Models\Store;
use App\Models\StoreType;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Store> */
class StoreFactory extends Factory
{
    protected $model = Store::class;

    public function definition(): array
    {
        return ['tenant_id' => Tenant::factory(), 'user_id' => fn (array $attributes) => Tenant::findOrFail($attributes['tenant_id'])->owner_user_id, 'store_type_id' => StoreType::factory(), 'name' => fake()->company(), 'slug' => fake()->unique()->slug(), 'status' => 'draft', 'currency' => 'USD', 'settings' => ['guest_checkout' => true, 'accent' => '#059669', 'payment_methods' => ['offline', 'cod']]];
    }
}
