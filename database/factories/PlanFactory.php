<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plan> */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        return ['name' => fake()->words(2, true), 'code' => fake()->unique()->slug(), 'amount_minor' => 2900, 'currency' => 'USD', 'interval' => 'month', 'trial_days' => 14, 'entitlements' => ['products' => 100, 'orders' => 1000, 'stores' => 1, 'staff' => 10], 'active' => true];
    }
}
