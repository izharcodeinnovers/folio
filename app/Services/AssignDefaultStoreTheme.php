<?php

namespace App\Services;

use App\Models\NavigationMenu;
use App\Models\Store;
use App\Models\StorefrontPage;
use App\Models\StorefrontState;
use App\Models\StoreTheme;
use App\Models\Theme;
use App\Models\ThemePublication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AssignDefaultStoreTheme
{
    public function handle(Store $store, ?Theme $theme = null, bool $preserveLegacyAccent = false): StorefrontState
    {
        return DB::transaction(function () use ($store, $theme, $preserveLegacyAccent): StorefrontState {
            $store = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            if ($existing = $store->storefrontState()->first()) {
                return $existing;
            }
            $theme ??= app(ThemeRegistry::class)->defaultFor($store->storeType);
            $installation = StoreTheme::firstOrCreate(['store_id' => $store->id, 'theme_id' => $theme->id], ['name' => $theme->name, 'installed_by' => $store->user_id]);
            $tokens = $theme->default_tokens;
            if ($preserveLegacyAccent && preg_match('/^#[0-9a-f]{6}$/i', $store->settings['accent'] ?? '')) {
                $tokens['primary'] = $store->settings['accent'];
            }
            $sealed = $installation->configurations()->create(['store_id' => $store->id, 'revision' => 1, 'state' => 'sealed', 'tokens' => $tokens, 'system_layouts' => $theme->default_blueprint['system_layouts'] ?? ['header' => 'standard', 'footer' => 'standard'], 'manifest' => ['version' => 1], 'content_hash' => hash('sha256', json_encode([$tokens, $theme->id])), 'sealed_at' => now(), 'sealed_by' => $store->user_id, 'created_by' => $store->user_id]);
            $home = StorefrontPage::firstOrCreate(['store_id' => $store->id, 'stable_key' => 'home'], ['kind' => 'home', 'created_by' => $store->user_id]);
            $homeVersion = $sealed->pages()->create(['store_id' => $store->id, 'storefront_page_id' => $home->id, 'title' => $store->name, 'slug' => '__home__', 'visibility' => 'published', 'locale' => $store->locale]);
            app(ThemeDraftService::class)->createBlueprintSections($store, $theme, $sealed, $homeVersion);
            $sealed->assets()->syncWithPivotValues(app(ThemeAssetService::class)->referencedAssetIds($sealed), ['store_id' => $store->id]);
            foreach (['header', 'footer'] as $key) {
                NavigationMenu::create(['store_id' => $store->id, 'configuration_id' => $sealed->id, 'key' => $key, 'name' => ucfirst($key), 'placement' => []]);
            }
            $state = StorefrontState::create(['store_id' => $store->id, 'published_configuration_id' => $sealed->id, 'generation' => 1, 'published_at' => now(), 'published_by' => $store->user_id]);
            ThemePublication::create(['store_id' => $store->id, 'configuration_id' => $sealed->id, 'idempotency_key' => (string) Str::uuid(), 'action' => 'initial', 'actor_user_id' => $store->user_id]);
            $draft = app(ThemeDraftService::class)->cloneConfiguration($sealed, $store->user_id);
            $installation->update(['draft_configuration_id' => $draft->id]);

            return $state;
        }, 3);
    }
}
