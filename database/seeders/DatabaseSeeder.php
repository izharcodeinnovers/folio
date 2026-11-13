<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DefaultUsersSeeder::class);
        $this->call(VendorStorefrontSeeder::class);
        $this->call(SubscriptionPlanSeeder::class);
    }
}
