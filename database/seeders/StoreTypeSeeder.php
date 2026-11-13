<?php

namespace Database\Seeders;

use App\Models\StoreType;
use App\Services\StoreFeatures;
use Illuminate\Database\Seeder;

class StoreTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['restaurant' => 'Restaurant', 'general-store' => 'General Store', 'ecommerce' => 'eCommerce', 'grocery' => 'Grocery', 'fashion' => 'Fashion', 'electronics' => 'Electronics'] as $slug => $name) {
            StoreType::firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => 'Catalog, orders and customer management for your '.strtolower($name).' business.', 'icon' => 'bag', 'features' => array_fill_keys(StoreFeatures::MODULES, true), 'is_active' => true, 'sort_order' => StoreType::count()]);
        }
    }
}
