<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\StorefrontPage;
use App\Models\User;

class StorefrontPagePolicy
{
    public function viewAny(User $user, Store $store): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $store, 'content', false);
    }

    public function view(User $user, StorefrontPage $storefrontPage): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $storefrontPage->store, 'content', false);
    }

    public function create(User $user, Store $store): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $store, 'content');
    }

    public function update(User $user, StorefrontPage $storefrontPage): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $storefrontPage->store, 'content');
    }

    public function delete(User $user, StorefrontPage $storefrontPage): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $storefrontPage->store, 'content') && ! $storefrontPage->versions()->whereHas('configuration', fn ($query) => $query->where('state', 'sealed'))->exists();
    }

    public function forceDelete(User $user, StorefrontPage $storefrontPage): bool
    {
        return false;
    }
}
