<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tenant> */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        return ['owner_user_id' => User::factory(), 'name' => fake()->company(), 'billing_email' => fake()->safeEmail(), 'status' => 'active'];
    }
}
