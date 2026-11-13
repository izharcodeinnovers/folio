<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Store;
use App\Models\StoreType;
use App\Models\Subscription;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OnboardVendorStore
{
    /** @return Builder<Theme> */
    public function availableThemes(): Builder
    {
        return Theme::query()->where('status', 'available')->whereIn('renderer_key', ThemeRegistry::RENDERERS)
            ->whereHas('family', fn (Builder $query) => $query->where('is_available', true));
    }

    public function basicPlan(): ?Plan
    {
        return Plan::where('tier', 'basic')->where('interval', 'month')->where('active', true)->first();
    }

    /** @param array<string, mixed> $data */
    public function handle(User $user, array $data): Store
    {
        return DB::transaction(function () use ($user, $data): Store {
            $type = StoreType::whereKey($data['store_type_id'])->where('is_active', true)->lockForUpdate()->first();
            if (! $type) {
                throw ValidationException::withMessages(['store_type_id' => 'This store type is no longer available.']);
            }
            $plan = Plan::where('tier', 'basic')->where('interval', 'month')->where('active', true)->lockForUpdate()->first();
            if (! $plan) {
                throw ValidationException::withMessages(['subscription' => 'The introductory Basic plan is temporarily unavailable. Please try again later.']);
            }
            $themeId = $data['theme_id'] ?? DB::table('store_type_theme_defaults')->where('store_type_id', $type->id)->value('theme_id');
            $theme = $this->availableThemes()->whereKey($themeId)
                ->whereHas('storeTypes', fn (Builder $query) => $query->whereKey($type->id))->lockForUpdate()->first();
            if (! $theme) {
                throw ValidationException::withMessages(['theme_id' => 'Choose an available theme compatible with your store type.']);
            }
            $store = app(ProvisionTenant::class)->handle($user, $data['store_name'], $type, $data['slug'], $theme);
            if (Subscription::where('tenant_id', $store->tenant_id)->exists()) {
                throw ValidationException::withMessages(['subscription' => 'This organization has already used its introductory offer. Contact support to continue.']);
            }
            $terms = $plan->toArray();
            $terms['entitlements']['stores'] = 1;
            $terms['onboarding_trial'] = true;
            $start = now();
            $subscription = Subscription::create(['tenant_id' => $store->tenant_id, 'plan_id' => $plan->id, 'intent' => 'purchase', 'status' => 'trialing', 'terms' => $terms, 'period_start' => $start, 'period_end' => $start->copy()->addMonthNoOverflow()]);
            $store->update(['status' => 'published', 'theme' => $theme->family->slug, 'settings' => array_merge($store->settings, ['about' => $data['description'] ?? '', 'phone' => $data['phone'] ?? '', 'address' => $data['address'] ?? '', 'support_email' => $user->email])]);
            app(AccessService::class)->audit($store, 'subscription.created', (string) $subscription->id);

            return $store;
        }, 3);
    }
}
