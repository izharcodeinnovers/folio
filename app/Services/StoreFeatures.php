<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Subscription;

class StoreFeatures
{
    public const MODULES = ['catalog', 'inventory', 'orders', 'customers', 'marketing', 'content', 'reports', 'shipping', 'taxes', 'api', 'team'];

    public function enabled(Store $store, string $module): bool
    {
        if (! in_array($module, self::MODULES, true)) {
            return true;
        }

        return $this->allows($store, $module, $store->tenant->subscriptions()->effective()->latest('id')->first());
    }

    public function themeCustomizationEnabled(Store $store): bool
    {
        $subscription = $store->tenant->subscriptions()->effective()->latest('id')->first();

        return $this->allows($store, 'content', $subscription)
            || ($subscription?->status === 'trialing' && ($store->storeType?->features['content'] ?? false));
    }

    private function allows(Store $store, string $module, ?Subscription $subscription): bool
    {
        if (! in_array($module, self::MODULES, true)) {
            return true;
        }
        // Type changes deliberately apply to existing stores immediately.
        if (! ($store->storeType?->features[$module] ?? false)) {
            return false;
        }
        if (! $subscription) {
            return false;
        }
        $planFeatures = $subscription->terms['features'] ?? [];
        if (! empty($subscription->terms['tier'])) {
            return (bool) ($planFeatures[$module] ?? false);
        }

        return ! array_key_exists($module, $planFeatures) || (bool) $planFeatures[$module];
    }

    public function all(Store $store): array
    {
        $subscription = $store->tenant->subscriptions()->effective()->latest('id')->first();

        return collect(self::MODULES)->mapWithKeys(fn ($module) => [$module => $this->allows($store, $module, $subscription)])->all();
    }
}
