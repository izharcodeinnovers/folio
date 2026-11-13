<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\ThemeConfiguration;
use App\Models\User;

class ThemeConfigurationPolicy
{
    public function viewAny(User $user, Store $store): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $store, 'content', false);
    }

    public function view(User $user, ThemeConfiguration $themeConfiguration): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $themeConfiguration->store, 'content', false);
    }

    public function create(User $user, Store $store): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $store, 'content');
    }

    public function update(User $user, ThemeConfiguration $themeConfiguration): bool
    {
        return $themeConfiguration->state === 'draft' && app(StoreThemePolicy::class)->allows($user, $themeConfiguration->store, 'content');
    }

    public function delete(User $user, ThemeConfiguration $themeConfiguration): bool
    {
        return $themeConfiguration->state === 'draft' && app(StoreThemePolicy::class)->allows($user, $themeConfiguration->store, 'content');
    }

    public function forceDelete(User $user, ThemeConfiguration $themeConfiguration): bool
    {
        return false;
    }
}
