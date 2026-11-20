<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\PlatformAdmin;
use App\Models\Store;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AccessService
{
    public const PLATFORM_ADMIN_PERMISSIONS = ['dashboard', 'support', 'tenants', 'billing', 'content', 'operations', 'staff', 'stores', 'store-types', 'reports'];

    public const ROLES = [
        'manager' => ['catalog', 'inventory', 'orders', 'customers', 'content', 'marketing', 'support', 'reports', 'settings'],
        'catalog' => ['catalog', 'content'],
        'warehouse' => ['inventory', 'orders'],
        'finance' => ['finance', 'reports'],
        'marketing' => ['marketing', 'content'],
        'support' => ['support', 'customers'],
        'readonly' => ['read'],
    ];

    public function membership(User $user, Store $store): ?TenantMembership
    {
        if (($user->store()->exists() && $store->user_id !== $user->id)) {
            return null;
        }
        $member = TenantMembership::where('tenant_id', $store->tenant_id)->where('user_id', $user->id)->where('status', 'active')->first();
        if (! $member || ($member->role === 'owner' && $store->user_id !== $user->id) || ($member->role !== 'owner' && ! in_array($store->id, $member->store_ids ?? [], true))) {
            return null;
        }

        if ($member->role !== 'owner' && ! app(StoreFeatures::class)->enabled($store, 'team')) {
            return null;
        }

        return $member;
    }

    public function store(User $user, Store $store, string $permission = 'read', bool $write = true): void
    {
        $member = $this->membership($user, $store);
        abort_unless($member, 404);
        $featureAllowed = $permission === 'theme'
            ? app(StoreFeatures::class)->themeCustomizationEnabled($store)
            : app(StoreFeatures::class)->enabled($store, $permission);
        abort_unless($featureAllowed, 403, 'This module is unavailable for your subscription or store type.');
        if ($write && ! in_array($permission, ['read', 'billing', 'support', 'reports'], true)) {
            abort_if(in_array($store->status, ['suspended', 'archived'], true), 403, 'This store is suspended or archived.');
        }
        if ($permission !== 'read') {
            if ($write && ! in_array($permission, ['billing', 'support', 'reports'], true)) {
                abort_unless($store->tenant->status === 'active', 403, 'This organization is suspended.');
            }
            $rolePermission = $permission === 'theme' ? 'content' : $permission;
            abort_unless($member->role === 'owner' || (! $write && $member->role === 'readonly') || in_array($rolePermission, $member->permissions ?? self::ROLES[$member->role] ?? [], true), 403);
        }
    }

    public function platform(string $permission): PlatformAdmin
    {
        $admin = Auth::guard('platform')->user();
        abort_unless($admin && $admin->active, 403);
        abort_unless($admin->role === 'admin', 403);

        return $admin;
    }

    public function audit(?Store $store, string $action, string $subject, array $changes = []): void
    {
        $actor = match (true) {
            request()->is('admin/*') => 'platform:'.(Auth::guard('platform')->user()?->email ?? 'system'),
            request()->routeIs('shop.*', 'customer.*') => 'customer:'.(Auth::guard('customer')->user()?->email ?? 'guest'),
            default => 'vendor:'.(Auth::guard('web')->user()?->email ?? 'system'),
        };
        AuditLog::create(['tenant_id' => $store?->tenant_id, 'store_id' => $store?->id, 'actor' => $actor, 'action' => $action, 'subject' => $subject, 'changes' => $changes]);
    }
}
