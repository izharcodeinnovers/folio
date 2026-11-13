<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StoreType;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\Theme;
use App\Models\User;
use App\Rules\StoreSlug;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProvisionTenant
{
    public function handle(User $user, ?string $name = null, ?StoreType $type = null, ?string $slug = null, ?Theme $theme = null): Store
    {
        try {
            return DB::transaction(function () use ($user, $name, $type, $slug, $theme) {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                if ($existing = $user->store()->first()) {
                    return $existing;
                }
                $type ??= StoreType::where('slug', 'general-store')->where('is_active', true)->first();
                if (! $type || ! $type->fresh()->is_active) {
                    throw ValidationException::withMessages(['store_type_id' => 'Choose an available store type.']);
                }
                $slug ??= Str::limit(Str::slug($name ?? $user->name), 50, '').'-'.Str::lower(Str::random(6));
                Validator::make(['slug' => $slug], ['slug' => ['required', new StoreSlug, 'unique:stores,slug']])->validate();
                $tenant = Tenant::firstOrCreate(['owner_user_id' => $user->id], ['name' => $name ?? $user->name.'’s organization', 'billing_email' => $user->email]);
                $member = TenantMembership::firstOrCreate(['tenant_id' => $tenant->id, 'user_id' => $user->id], ['role' => 'owner', 'status' => 'active']);
                if ($member->role !== 'owner' || $member->status !== 'active') {
                    throw ValidationException::withMessages(['store' => 'This account has a conflicting organization membership. Contact support.']);
                }

                $store = Store::create(['user_id' => $user->id, 'store_type_id' => $type->id, 'tenant_id' => $tenant->id, 'name' => $name ?? $user->name.'’s store', 'slug' => $slug, 'settings' => ['guest_checkout' => true, 'minimum_order_minor' => 0, 'accent' => '#059669', 'payment_methods' => ['offline', 'cod']]])->refresh();
                app(AssignDefaultStoreTheme::class)->handle($store, $theme);

                return $store;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['slug' => 'This account already owns a store or the subdomain was just taken. Reload and choose another subdomain.']);
        }
    }
}
