<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMembership;
use Illuminate\Validation\ValidationException;

class EntitlementService
{
    public function active(Tenant $tenant): Subscription
    {
        $subscription = Subscription::where('tenant_id', $tenant->id)->effective()->latest('id')->first();
        if (! $subscription) {
            throw ValidationException::withMessages(['subscription' => 'An active subscription or trial is required. Choose a plan in Billing.']);
        }

        return $subscription;
    }

    public function checkStaffInvitation(Store $store, ?int $invitationId = null): void
    {
        abort_unless(app(StoreFeatures::class)->enabled($store, 'team'), 403, 'Team access is unavailable for your subscription or store type.');
        $subscription = $this->active($store->tenant);
        $members = TenantMembership::where('tenant_id', $store->tenant_id)->where('status', 'active');
        if (empty($subscription->terms['tier'])) {
            $members->where('role', '!=', 'owner');
        }
        $pending = Invitation::where('tenant_id', $store->tenant_id)->whereNull('accepted_at')->where('expires_at', '>', now());
        if ($invitationId !== null) {
            $pending->whereKeyNot($invitationId);
        }
        $this->check($store, 'staff', $members->count() + $pending->count());
    }

    public function check(Store $store, string $feature, int $current): void
    {
        $subscription = $this->active($store->tenant);
        $entitlements = $subscription->terms['entitlements'] ?? [];
        $limit = array_key_exists($feature, $entitlements) ? $entitlements[$feature] : 0;
        if ($limit !== null && $limit !== 'unlimited' && $current >= (int) $limit) {
            throw ValidationException::withMessages(['subscription' => "Your plan's {$feature} limit has been reached."]);
        }
    }
}
