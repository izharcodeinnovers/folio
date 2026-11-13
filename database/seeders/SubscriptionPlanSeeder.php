<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Services\StoreFeatures;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $tiers = [
                'basic' => ['name' => 'Basic', 'month' => 1900, 'year' => 19000, 'products' => 100, 'orders' => 1000, 'staff' => 1, 'modules' => ['catalog', 'inventory', 'orders', 'customers', 'shipping', 'taxes']],
                'standard' => ['name' => 'Standard', 'month' => 4900, 'year' => 49000, 'products' => 1000, 'orders' => 10000, 'staff' => 1, 'modules' => ['catalog', 'inventory', 'orders', 'customers', 'shipping', 'taxes', 'marketing', 'content', 'reports']],
                'premium' => ['name' => 'Premium', 'month' => 9900, 'year' => 99000, 'products' => 10000, 'orders' => 100000, 'staff' => 10, 'modules' => StoreFeatures::MODULES],
            ];
            foreach ($tiers as $tier => $defaults) {
                $existing = Plan::where('tier', $tier)->first();
                foreach (['month', 'year'] as $interval) {
                    Plan::firstOrCreate(['tier' => $tier, 'interval' => $interval], [
                        'code' => 'folio-'.$tier.'-'.$interval,
                        'name' => $existing?->name ?? $defaults['name'],
                        'version' => 1, 'amount_minor' => $defaults[$interval], 'currency' => 'USD',
                        'trial_days' => $existing?->trial_days ?? 14,
                        'active' => $existing?->active ?? true,
                        'entitlements' => $existing?->entitlements ?? ['products' => $defaults['products'], 'orders' => $defaults['orders'], 'stores' => 1, 'staff' => $defaults['staff']],
                        'features' => $existing?->features ?? array_replace(array_fill_keys(StoreFeatures::MODULES, false), array_fill_keys($defaults['modules'], true)),
                    ]);
                }
            }
            Plan::whereNull('tier')->orWhereNotIn('tier', array_keys($tiers))->update(['active' => false]);
        });
    }
}
