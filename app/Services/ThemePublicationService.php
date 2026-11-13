<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StorefrontState;
use App\Models\StoreTheme;
use App\Models\ThemeAsset;
use App\Models\ThemeConfiguration;
use App\Models\ThemePublication;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ThemePublicationService
{
    public function publish(Store $store, StoreTheme $installation, int $expectedGeneration, int $expectedLockVersion, string $key, ?int $actorId, string $action = 'publish'): ThemePublication
    {
        abort_unless($installation->store_id === $store->id && ! $installation->archived_at, 404);

        return DB::transaction(function () use ($store, $installation, $expectedGeneration, $expectedLockVersion, $key, $actorId, $action) {
            $previous = ThemePublication::where('store_id', $store->id)->where('idempotency_key', $key)->first();
            if ($previous) {
                return $previous;
            }
            $state = StorefrontState::whereKey($store->id)->lockForUpdate()->firstOrFail();
            if ($state->generation !== $expectedGeneration) {
                throw ValidationException::withMessages(['generation' => 'The live storefront changed. Reload before publishing.']);
            }
            $installation = StoreTheme::where('store_id', $store->id)->whereKey($installation->id)->lockForUpdate()->firstOrFail();
            $draft = ThemeConfiguration::where('store_id', $store->id)->where('store_theme_id', $installation->id)->whereKey($installation->draft_configuration_id)->lockForUpdate()->firstOrFail();
            if ($draft->state !== 'draft' || $draft->lock_version !== $expectedLockVersion) {
                throw ValidationException::withMessages(['lock_version' => 'This draft changed. Reload before publishing.']);
            }
            if ($action !== 'seed' && app(SeededThemeCatalog::class)->isDemoStore($store)) {
                app(SeededThemeCatalog::class)->restoreLegacyHomepage($store, $installation->theme, $draft);
                $categories = app(SeededThemeCatalog::class)->activate($store, $installation->theme, $draft);
                app(SeededThemeCatalog::class)->setCategoryNavigation($draft, $categories, false);
            }
            $this->validatePublication($store, $installation, $draft);
            $manifest = $this->manifest($draft);
            $draft->update(['state' => 'sealed', 'sealed_by' => $actorId, 'sealed_at' => now(), 'manifest' => $manifest, 'content_hash' => hash('sha256', json_encode($manifest, JSON_THROW_ON_ERROR))]);
            $publication = ThemePublication::create(['store_id' => $store->id, 'configuration_id' => $draft->id, 'previous_configuration_id' => $state->published_configuration_id, 'idempotency_key' => $key, 'action' => $action, 'actor_user_id' => $actorId]);
            $state->update(['published_configuration_id' => $draft->id, 'generation' => $state->generation + 1, 'published_at' => now(), 'published_by' => $actorId]);
            $nextDraft = app(ThemeDraftService::class)->cloneConfiguration($draft, $actorId);
            $installation->update(['draft_configuration_id' => $nextDraft->id]);
            request()->attributes->remove('published_theme_'.$store->id);
            app(AccessService::class)->audit($store, 'theme.'.$action, (string) $draft->id);

            return $publication;
        }, 3);
    }

    public function reset(Store $store, StoreTheme $installation, int $lockVersion, ?int $actorId, string $mode = 'published'): ThemeConfiguration
    {
        return DB::transaction(function () use ($store, $installation, $lockVersion, $actorId, $mode) {
            $installation = StoreTheme::where('store_id', $store->id)->whereKey($installation->id)->lockForUpdate()->firstOrFail();
            abort_if($installation->archived_at, 404);
            $old = $installation->configurations()->where('store_id', $store->id)->findOrFail($installation->draft_configuration_id);
            abort_unless($old && $old->state === 'draft', 409);
            if ($old->lock_version !== $lockVersion) {
                throw ValidationException::withMessages(['lock_version' => 'The draft changed. Reload before resetting.']);
            }
            if ($mode === 'defaults') {
                $new = app(ThemeDraftService::class)->cloneConfiguration($old, $actorId);
                $new->update([
                    'tokens' => $installation->theme->default_tokens,
                    'system_layouts' => $installation->theme->default_blueprint['system_layouts'] ?? ['header' => 'standard', 'footer' => 'standard'],
                ]);
                app(ThemeDraftService::class)->resetHomepageToThemeDefaults($store, $new, $installation->theme);
                foreach ($new->menus as $menu) {
                    $menu->items()->update(['parent_id' => null]);
                    $menu->items()->delete();
                    $menu->delete();
                }
                foreach (['header', 'footer'] as $placement) {
                    $new->menus()->create(['store_id' => $store->id, 'key' => $placement, 'name' => ucfirst($placement), 'placement' => []]);
                }
                $new->unsetRelation('menus');
                $new->assets()->detach();
                $new->assets()->syncWithPivotValues(app(ThemeAssetService::class)->referencedAssetIds($new), ['store_id' => $store->id]);
            } else {
                $base = $old->base_configuration_id ? ThemeConfiguration::where('store_id', $store->id)->findOrFail($old->base_configuration_id) : null;
                $new = $base && $base->store_theme_id === $installation->id
                    ? app(ThemeDraftService::class)->cloneConfiguration($base, $actorId)
                    : app(ThemeDraftService::class)->newDefaultDraft($store, $installation, $actorId);
            }
            $installation->update(['draft_configuration_id' => $new->id]);

            return $new;
        }, 3);
    }

    private function validatePublication(Store $store, StoreTheme $installation, ThemeConfiguration $draft): void
    {
        abort_unless(in_array($installation->theme->renderer_key, ThemeRegistry::RENDERERS, true), 422);
        abort_unless($installation->theme->storeTypes()->whereKey($store->store_type_id)->exists(), 422);
        $draft->load('pages.page', 'pages.sections.template', 'menus.items', 'redirects');
        if ($draft->pages->where('slug', '__home__')->count() !== 1) {
            throw ValidationException::withMessages(['pages' => 'A homepage is required.']);
        }
        foreach ($draft->pages as $page) {
            abort_unless($page->page->store_id === $store->id, 422);
            foreach ($page->sections as $section) {
                abort_unless(isset(ThemeRegistry::SECTIONS[$section->template->renderer_key]) && $installation->theme->sectionTemplates()->whereKey($section->section_template_id)->exists() && $section->template->storeTypes()->whereKey($store->store_type_id)->exists(), 422);
            }
        }
        foreach ($draft->menus as $menu) {
            foreach ($menu->items as $item) {
                if (! $item->enabled) {
                    continue;
                }
                if ($item->target_type === 'page') {
                    abort_unless($draft->pages->firstWhere('storefront_page_id', $item->target['id'] ?? null)?->visibility === 'published', 422);
                } elseif ($item->target_type === 'product') {
                    abort_unless($store->products()->whereKey($item->target['id'] ?? 0)->where('status', 'published')->exists(), 422);
                } elseif ($item->target_type === 'category') {
                    abort_unless($store->categories()->whereKey($item->target['id'] ?? 0)->where('active', true)->exists(), 422);
                }
            }
        }
        foreach ($draft->redirects as $redirect) {
            $target = $draft->pages->firstWhere('storefront_page_id', $redirect->target_page_id);
            abort_unless($target && $target->visibility === 'published' && ! $draft->pages->contains('slug', $redirect->from_slug), 422);
        }
        $assetIds = app(ThemeAssetService::class)->referencedAssetIds($draft);
        if (ThemeAsset::where('store_id', $store->id)->whereIn('id', $assetIds)->where('processing_status', 'ready')->count() !== count($assetIds)) {
            throw ValidationException::withMessages(['assets' => 'An image is missing or still processing.']);
        }
        $draft->assets()->syncWithPivotValues($assetIds, ['store_id' => $store->id]);
    }

    private function manifest(ThemeConfiguration $draft): array
    {
        return ['schema' => 1, 'theme_id' => $draft->installation->theme_id, 'tokens' => $draft->tokens,
            'pages' => $draft->pages->map(fn ($page) => ['id' => $page->storefront_page_id, 'slug' => $page->slug, 'sections' => $page->sections->map(fn ($section) => [$section->stable_key, $section->section_template_id, $section->settings, $section->source, $section->responsive])->all()])->all(),
            'menus' => $draft->menus->map(fn ($menu) => [$menu->key, $menu->items->map(fn ($item) => [$item->label, $item->target_type, $item->target])->all()])->all(),
            'redirects' => $draft->redirects->map(fn ($redirect) => [$redirect->from_slug, $redirect->target_page_id])->all()];
    }
}
