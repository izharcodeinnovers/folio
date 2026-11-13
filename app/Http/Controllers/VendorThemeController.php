<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\StoreTheme;
use App\Models\Theme;
use App\Services\AccessService;
use App\Services\ThemeDraftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorThemeController extends Controller
{
    public function index(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'settings', false);
        $store->load('storefrontState.publishedConfiguration');

        return Inertia::render('Vendor/Themes/Index', [
            'store' => $store,
            'activeConfigurationId' => $store->storefrontState?->published_configuration_id,
            'generation' => $store->storefrontState?->generation,
            'themes' => Theme::query()->where('status', 'available')->whereHas('family', fn ($query) => $query->where('is_available', true))->whereHas('storeTypes', fn ($query) => $query->whereKey($store->store_type_id))->with('family')->get()->map(fn ($theme) => $theme->only(['id', 'name', 'version', 'renderer_key', 'preview_asset_path', 'default_tokens']) + ['family' => $theme->family->only(['name', 'slug', 'description'])]),
            'previewProducts' => $store->products()->where('status', 'published')->latest()->limit(3)->get(['id', 'name', 'image_path']),
            'installations' => $store->storeThemes()->with(['theme.family', 'draftConfiguration'])->get()->map(fn ($installation) => ['id' => $installation->id, 'theme_id' => $installation->theme_id, 'name' => $installation->name, 'draft_configuration_id' => $installation->draft_configuration_id, 'draft_lock_version' => $installation->draftConfiguration?->lock_version, 'archived_at' => $installation->archived_at, 'active' => $installation->configurations()->whereKey($store->storefrontState?->published_configuration_id)->exists()]),
            'history' => $store->themePublications()->latest()->limit(30)->get(['id', 'configuration_id', 'action', 'created_at']),
        ]);
    }

    public function install(Request $request, Store $store): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');
        $data = $request->validate(['theme_id' => ['required', 'integer']]);
        $installation = app(ThemeDraftService::class)->install($store, Theme::findOrFail($data['theme_id']), $request->user()->id);

        return redirect()->route('vendor.themes.edit', [$store->slug, $installation->id])->with('success', 'Theme added. Your live storefront is unchanged.');
    }

    public function archive(Request $request, Store $store, StoreTheme $installation): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');
        abort_unless($installation->store_id === $store->id, 404);
        abort_if($installation->configurations()->whereKey($store->storefrontState->published_configuration_id)->exists(), 422, 'The active theme cannot be archived.');
        $installation->update(['archived_at' => now()]);

        return back()->with('success', 'Theme archived. Its published history remains available.');
    }
}
