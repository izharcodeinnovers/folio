<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StoreArchitectureAudit
{
    public function issues(): array
    {
        $issues = [];
        $owners = [];
        $tenants = [];
        $slugs = [];
        foreach (DB::table('stores')->orderBy('id')->get() as $store) {
            $tenant = DB::table('tenants')->find($store->tenant_id);
            $owner = $store->user_id ?? $tenant?->owner_user_id;
            if (! $owner || ! DB::table('users')->where('id', $owner)->exists()) {
                $issues[] = "Store {$store->id}: missing owner.";
            } elseif (isset($owners[$owner])) {
                $issues[] = "Stores {$owners[$owner]} and {$store->id}: duplicate owner {$owner}.";
            }
            $owners[$owner] = $store->id;
            if (isset($tenants[$store->tenant_id])) {
                $issues[] = "Tenant {$store->tenant_id}: multiple stores require manual resolution.";
            }
            $tenants[$store->tenant_id] = true;
            if ($tenant && $owner !== $tenant->owner_user_id) {
                $issues[] = "Store {$store->id}: owner conflicts with tenant owner.";
            }
            $membership = DB::table('tenant_memberships')->where('tenant_id', $store->tenant_id)->where('user_id', $owner)->first();
            if (! $membership || $membership->role !== 'owner' || $membership->status !== 'active') {
                $issues[] = "Store {$store->id}: missing active owner membership.";
            }
            if (! preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $store->slug) || in_array($store->slug, config('tenancy.reserved_slugs'), true)) {
                $issues[] = "Store {$store->id}: invalid or reserved subdomain {$store->slug}.";
            }
            if (isset($slugs[strtolower($store->slug)])) {
                $issues[] = "Store {$store->id}: duplicate case-insensitive subdomain.";
            }
            $slugs[strtolower($store->slug)] = true;
            if (($store->store_type_id ?? null) && ! DB::table('store_types')->where('id', $store->store_type_id)->exists()) {
                $issues[] = "Store {$store->id}: invalid store type.";
            }
        }

        return $issues;
    }
}
