<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ThemeRegistrySeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ThemeSeeder::class);
    }
}
