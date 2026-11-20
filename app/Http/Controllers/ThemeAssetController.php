<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\ThemeAsset;
use App\Services\AccessService;
use App\Services\ThemeAssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ThemeAssetController extends Controller
{
    public function upload(Request $request, Store $store): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'theme');
        $data = $request->validate(['image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'], 'alt_text' => ['nullable', 'string', 'max:250']]);
        $asset = app(ThemeAssetService::class)->upload($store, $data['image'], $request->user()->id, $data['alt_text'] ?? null);

        return back()->with([
            'success' => 'Image uploaded.',
            'uploadedThemeAssetId' => $asset->id,
        ]);
    }

    public function privateAsset(Request $request, Store $store, ThemeAsset $asset): StreamedResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'theme', false);
        abort_unless($asset->store_id === $store->id, 404);

        return $this->deliver($asset, $request->query('variant', 'medium'), true);
    }

    public function publicAsset(Store $store, ThemeAsset $asset, string $variant = 'medium'): StreamedResponse
    {
        abort_unless($store->hasPublicStorefront() && $asset->store_id === $store->id && $asset->processing_status === 'ready', 404);
        abort_unless($store->storefrontState && DB::table('theme_configuration_assets')->join('theme_configurations', 'theme_configurations.id', '=', 'theme_configuration_assets.configuration_id')->where('theme_configuration_assets.store_id', $store->id)->where('theme_configuration_assets.theme_asset_id', $asset->id)->where('theme_configurations.state', 'sealed')->exists(), 404);

        return $this->deliver($asset, $variant, false);
    }

    public function destroy(Request $request, Store $store, ThemeAsset $asset): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'theme');
        abort_unless($asset->store_id === $store->id, 404);
        if ($asset->configurations()->exists()) {
            $message = 'This image is in use and cannot be deleted.';
            if ($request->header('X-Inertia')) {
                return back()->withErrors(['asset' => $message]);
            }

            abort(422, $message);
        }
        $asset->delete();

        return back()->with('success', 'Image removed from the library.');
    }

    public function update(Request $request, Store $store, ThemeAsset $asset): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'theme');
        abort_unless($asset->store_id === $store->id, 404);
        $data = $request->validate(['alt_text' => ['nullable', 'string', 'max:250']]);
        $asset->update(['alt_text' => $data['alt_text'] ?? null]);

        return back()->with('success', 'Image description saved.');
    }

    private function deliver(ThemeAsset $asset, string $variant, bool $private): StreamedResponse
    {
        abort_unless(in_array($variant, ['original', 'thumbnail', 'small', 'medium', 'large', 'favicon'], true), 404);
        $choice = $variant === 'original' ? null : $asset->variants()->where('variant_key', $variant)->firstOrFail();
        $path = $choice?->path ?? $asset->original_path;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Content-Type' => $choice?->mime_type ?? $asset->mime_type, 'Cache-Control' => $private ? 'private, no-store' : 'public, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }
}
