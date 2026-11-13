<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublishThemeRequest;
use App\Models\Store;
use App\Models\StoreTheme;
use App\Models\ThemeConfiguration;
use App\Services\AccessService;
use App\Services\ThemeDraftService;
use App\Services\ThemePublicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ThemePublicationController extends Controller
{
    public function publish(PublishThemeRequest $request, Store $store, StoreTheme $installation): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');
        abort_unless($installation->store_id === $store->id && ! $installation->archived_at, 404);
        $data = $request->validated();
        $action = $installation->configurations()->whereKey($store->storefrontState->published_configuration_id)->exists() ? 'publish' : 'activate';
        app(ThemePublicationService::class)->publish($store, $installation, $data['generation'], $data['lock_version'], $data['idempotency_key'], $request->user()->id, $action);

        return redirect()->route('vendor.themes.index', $store->slug)->with('success', 'Theme published to your storefront.');
    }

    public function reset(Request $request, Store $store, StoreTheme $installation): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');
        abort_unless($installation->store_id === $store->id, 404);
        $data = $request->validate(['lock_version' => ['required', 'integer', 'min:1'], 'mode' => ['nullable', 'in:published,defaults']]);
        app(ThemePublicationService::class)->reset($store, $installation, $data['lock_version'], $request->user()->id, $data['mode'] ?? 'published');

        return back()->with('success', 'Draft restored. The live storefront is unchanged.');
    }

    public function rollback(Request $request, Store $store, ThemeConfiguration $configuration): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');
        abort_unless($configuration->store_id === $store->id && $configuration->state === 'sealed', 404);
        $data = $request->validate(['generation' => ['required', 'integer', 'min:1'], 'idempotency_key' => ['required', 'uuid']]);
        DB::transaction(function () use ($store, $configuration, $data, $request): void {
            if ($store->themePublications()->where('idempotency_key', $data['idempotency_key'])->exists()) {
                return;
            }
            $installation = $configuration->installation;
            $draft = app(ThemeDraftService::class)->cloneConfiguration($configuration, $request->user()->id);
            $installation->update(['draft_configuration_id' => $draft->id]);
            app(ThemePublicationService::class)->publish($store, $installation, $data['generation'], $draft->lock_version, $data['idempotency_key'], $request->user()->id, 'rollback');
        }, 3);

        return back()->with('success', 'Previous design restored as a new release.');
    }
}
