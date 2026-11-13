<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\ThemeAsset;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ThemeAssetPolicy
{
    public function viewAny(User $user, Store $store): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $store, 'content', false);
    }

    public function view(User $user, ThemeAsset $themeAsset): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $themeAsset->store, 'content', false);
    }

    public function create(User $user, Store $store): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $store, 'content');
    }

    public function update(User $user, ThemeAsset $themeAsset): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $themeAsset->store, 'content');
    }

    public function delete(User $user, ThemeAsset $themeAsset): bool
    {
        return app(StoreThemePolicy::class)->allows($user, $themeAsset->store, 'content') && ! DB::table('theme_configuration_assets')->where('theme_asset_id', $themeAsset->id)->exists();
    }

    public function forceDelete(User $user, ThemeAsset $themeAsset): bool
    {
        return false;
    }
}
