<?php

namespace App\Services;

use App\Models\NavigationMenu;
use App\Models\NavigationMenuItem;
use App\Models\PageRedirect;
use App\Models\PageSection;
use App\Models\SectionTemplate;
use App\Models\Store;
use App\Models\StorefrontPage;
use App\Models\StorefrontPageVersion;
use App\Models\StoreTheme;
use App\Models\Theme;
use App\Models\ThemeAsset;
use App\Models\ThemeConfiguration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ThemeDraftService
{
    public function cloneConfiguration(ThemeConfiguration $source, ?int $actorId = null): ThemeConfiguration
    {
        $source->loadMissing('pages.sections', 'menus.items', 'assets', 'redirects');
        $nextRevision = $source->installation->configurations()->max('revision') + 1;
        $draft = ThemeConfiguration::create(['store_id' => $source->store_id, 'store_theme_id' => $source->store_theme_id, 'revision' => $nextRevision, 'state' => 'draft', 'tokens' => $source->tokens, 'system_layouts' => $source->system_layouts, 'base_configuration_id' => $source->id, 'created_by' => $actorId]);
        foreach ($source->pages as $page) {
            $copy = $draft->pages()->create($page->only(['store_id', 'storefront_page_id', 'title', 'slug', 'visibility', 'visible_from', 'seo_title', 'seo_description', 'og_asset_id', 'robots_noindex', 'locale', 'layout_key']));
            foreach ($page->sections as $section) {
                $copy->sections()->create($section->only(['store_id', 'section_template_id', 'stable_key', 'position', 'enabled', 'visible_from', 'visible_until', 'settings', 'source', 'responsive']) + ['configuration_id' => $draft->id]);
            }
        }
        foreach ($source->menus as $menu) {
            $copy = NavigationMenu::create(['store_id' => $source->store_id, 'configuration_id' => $draft->id, 'key' => $menu->key, 'name' => $menu->name, 'placement' => $menu->placement]);
            $map = [];
            foreach ($menu->items->sortBy('id') as $item) {
                $new = NavigationMenuItem::create(['store_id' => $source->store_id, 'configuration_id' => $draft->id, 'navigation_menu_id' => $copy->id, 'parent_id' => $item->parent_id ? ($map[$item->parent_id] ?? null) : null, 'label' => $item->label, 'position' => $item->position, 'enabled' => $item->enabled, 'target_type' => $item->target_type, 'target' => $item->target, 'open_in_new_tab' => $item->open_in_new_tab]);
                $map[$item->id] = $new->id;
            }
        }
        foreach ($source->redirects as $redirect) {
            PageRedirect::create(['store_id' => $source->store_id, 'configuration_id' => $draft->id, 'from_slug' => $redirect->from_slug, 'target_page_id' => $redirect->target_page_id]);
        }
        $draft->assets()->syncWithPivotValues($source->assets->modelKeys(), ['store_id' => $source->store_id]);

        return $draft->refresh();
    }

    public function install(Store $store, Theme $theme, ?int $actorId): StoreTheme
    {
        abort_unless(app(ThemeCompatibilityService::class)->canInstall($store, $theme), 422);

        return DB::transaction(function () use ($store, $theme, $actorId) {
            $store = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $installation = StoreTheme::firstOrCreate(['store_id' => $store->id, 'theme_id' => $theme->id], ['name' => $theme->name, 'installed_by' => $actorId]);
            if (! $installation->draft_configuration_id) {
                $draft = $this->newDefaultDraft($store, $installation, $actorId);
                $source = $store->storefrontState?->publishedConfiguration;
                if ($source) {
                    $this->copyCustomPagesToInstallation($source, $draft, $theme);
                }
                if (app(SeededThemeCatalog::class)->isDemoStore($store)) {
                    $categories = app(SeededThemeCatalog::class)->ensure($store, $theme)['categories'];
                    app(SeededThemeCatalog::class)->setCategoryNavigation($draft, $categories);
                }
                $installation->update(['draft_configuration_id' => $draft->id]);
            }
            if ($installation->archived_at) {
                $installation->update(['archived_at' => null]);
            }

            return $installation->refresh();
        }, 3);
    }

    private function copyCustomPagesToInstallation(ThemeConfiguration $source, ThemeConfiguration $target, Theme $theme): void
    {
        $source->loadMissing('pages.sections', 'redirects');
        abort_unless($source->store_id === $target->store_id, 404);
        $supportedTemplateIds = $theme->sectionTemplates()->pluck('section_templates.id')->all();
        foreach ($source->pages as $page) {
            if ($page->slug === '__home__') {
                continue;
            }

            $copy = $target->pages()->create($page->only(['store_id', 'storefront_page_id', 'title', 'slug', 'visibility', 'visible_from', 'seo_title', 'seo_description', 'og_asset_id', 'robots_noindex', 'locale', 'layout_key']));
            foreach ($page->sections as $section) {
                if (in_array($section->section_template_id, $supportedTemplateIds, true)) {
                    $copy->sections()->create($section->only(['store_id', 'section_template_id', 'stable_key', 'position', 'enabled', 'visible_from', 'visible_until', 'settings', 'source', 'responsive']) + ['configuration_id' => $target->id]);
                }
            }
        }
        foreach ($source->redirects as $redirect) {
            PageRedirect::create(['store_id' => $source->store_id, 'configuration_id' => $target->id, 'from_slug' => $redirect->from_slug, 'target_page_id' => $redirect->target_page_id]);
        }
        $assetIds = app(ThemeAssetService::class)->referencedAssetIds($target);
        $target->assets()->syncWithPivotValues($assetIds, ['store_id' => $source->store_id]);
    }

    public function newDefaultDraft(Store $store, StoreTheme $installation, ?int $actorId): ThemeConfiguration
    {
        abort_unless($installation->store_id === $store->id, 404);
        $theme = $installation->theme;
        $draft = ThemeConfiguration::create(['store_id' => $store->id, 'store_theme_id' => $installation->id, 'revision' => ($installation->configurations()->max('revision') ?? 0) + 1, 'state' => 'draft', 'tokens' => $theme->default_tokens, 'system_layouts' => $theme->default_blueprint['system_layouts'] ?? ['header' => 'standard', 'footer' => 'standard'], 'created_by' => $actorId]);
        $home = StorefrontPage::where('store_id', $store->id)->where('stable_key', 'home')->firstOrFail();
        $version = $draft->pages()->create(['store_id' => $store->id, 'storefront_page_id' => $home->id, 'title' => $store->name, 'slug' => '__home__', 'visibility' => 'published', 'locale' => $store->locale]);
        $this->createBlueprintSections($store, $theme, $draft, $version);
        foreach (['header', 'footer'] as $key) {
            NavigationMenu::create(['store_id' => $store->id, 'configuration_id' => $draft->id, 'key' => $key, 'name' => ucfirst($key), 'placement' => []]);
        }

        return $draft->refresh();
    }

    public function resetHomepageToThemeDefaults(Store $store, ThemeConfiguration $draft, Theme $theme): void
    {
        abort_unless($draft->store_id === $store->id && $draft->state === 'draft' && $draft->installation->theme_id === $theme->id, 404);
        $home = $draft->pages()->where('slug', '__home__')->firstOrFail();
        $home->update(['layout_key' => 'standard', 'visibility' => 'published', 'visible_from' => null]);
        $home->sections()->delete();
        $this->createBlueprintSections($store, $theme, $draft, $home);
    }

    public function createBlueprintSections(Store $store, Theme $theme, ThemeConfiguration $draft, StorefrontPageVersion $page): void
    {
        abort_unless($draft->store_id === $store->id && $page->store_id === $store->id && $page->configuration_id === $draft->id && $draft->installation->theme_id === $theme->id, 404);
        $templates = $theme->sectionTemplates()->get()->keyBy('key');

        foreach ($theme->default_blueprint['home'] ?? [] as $position => $definition) {
            $key = is_string($definition) ? $definition : ($definition['key'] ?? null);
            $template = $templates->get($key);

            if (! $template) {
                continue;
            }

            $settings = is_array($definition) ? ($definition['settings'] ?? []) : [];
            $page->sections()->create([
                'store_id' => $store->id,
                'configuration_id' => $draft->id,
                'section_template_id' => $template->id,
                'stable_key' => (string) Str::uuid(),
                'position' => $position,
                'settings' => app(ThemePresetMedia::class)->settings($store, $theme, $key, array_replace($theme->sectionDefaults($template), $settings)),
                'source' => [],
                'responsive' => [],
            ]);
        }
    }

    public function save(Store $store, StoreTheme $installation, array $data, ?int $actorId): ThemeConfiguration
    {
        return DB::transaction(function () use ($store, $installation, $data, $actorId) {
            $installation = StoreTheme::where('store_id', $store->id)->whereKey($installation->id)->lockForUpdate()->firstOrFail();
            abort_if($installation->archived_at, 404);
            $draft = ThemeConfiguration::where('store_id', $store->id)->where('store_theme_id', $installation->id)->whereKey($installation->draft_configuration_id)->lockForUpdate()->firstOrFail();
            abort_unless($draft->state === 'draft', 409);
            if ((int) $data['lock_version'] !== (int) $draft->lock_version) {
                throw ValidationException::withMessages(['lock_version' => 'This draft changed in another tab. Reload before saving.']);
            }
            $theme = $installation->theme;
            $tokens = $data['tokens'];
            $draft->update(['tokens' => $tokens, 'system_layouts' => $data['system_layouts'] ?? $draft->system_layouts, 'lock_version' => $draft->lock_version + 1]);
            $existingVersions = $draft->pages()->get()->keyBy('storefront_page_id');
            $previousSlugs = $existingVersions->mapWithKeys(fn ($page) => [$page->storefront_page_id => $page->slug]);
            foreach ($existingVersions as $existing) {
                $existing->update(['slug' => '__draft_'.$existing->id]);
            }
            $kept = [];
            $slugs = [];
            foreach ($data['pages'] as $entry) {
                $identity = isset($entry['page_id']) ? StorefrontPage::where('store_id', $store->id)->findOrFail($entry['page_id']) : StorefrontPage::create(['store_id' => $store->id, 'stable_key' => (string) Str::uuid(), 'kind' => 'custom', 'created_by' => $actorId]);
                $slug = $identity->kind === 'home' ? '__home__' : Str::slug($entry['slug']);
                if ($slug === '' || in_array($slug, ['__home__', 'product', 'products', 'cart', 'checkout', 'account', 'vendor', 'admin', 'journal', 'login', 'pages'], true) && $identity->kind !== 'home' || isset($slugs[$slug])) {
                    throw ValidationException::withMessages(['pages' => 'Page slugs must be unique and cannot use reserved storefront paths.']);
                }
                $slugs[$slug] = true;
                $version = $existingVersions->get($identity->id);
                $previousSlug = $previousSlugs[$identity->id] ?? null;
                $values = ['title' => $entry['title'], 'slug' => $slug, 'visibility' => $entry['visibility'], 'visible_from' => $entry['visible_from'] ?? null, 'seo_title' => $entry['seo_title'] ?? null, 'seo_description' => $entry['seo_description'] ?? null, 'robots_noindex' => $entry['robots_noindex'] ?? false, 'layout_key' => $entry['layout_key'] ?? 'standard'];
                if ($version) {
                    $version->update($values);
                } else {
                    $version = $draft->pages()->create($values + ['store_id' => $store->id, 'storefront_page_id' => $identity->id, 'locale' => $store->locale]);
                }
                if ($previousSlug && $previousSlug !== $slug && $previousSlug !== '__home__' && $identity->kind !== 'home') {
                    PageRedirect::updateOrCreate(['store_id' => $store->id, 'configuration_id' => $draft->id, 'from_slug' => $previousSlug], ['target_page_id' => $identity->id]);
                }
                $kept[] = $version->id;
                $version->sections()->delete();
                $keys = collect($entry['sections'] ?? [])->pluck('stable_key')->filter();
                if ($keys->count() !== $keys->unique()->count()) {
                    throw ValidationException::withMessages(['pages' => 'A section appears more than once on the same page.']);
                }
                foreach ($entry['sections'] ?? [] as $position => $section) {
                    $template = SectionTemplate::whereKey($section['template_id'])->where('status', 'available')->firstOrFail();
                    $settings = $section['settings'] ?? [];
                    abort_unless(app(ThemeCompatibilityService::class)->supportsSection($store, $theme, $template, $identity->kind, $settings['layout'] ?? 'standard'), 422);
                    if (isset($settings['category_id']) && ! $store->categories()->whereKey($settings['category_id'])->exists()) {
                        throw ValidationException::withMessages(['pages' => 'Choose a category belonging to this store.']);
                    }
                    if (! empty($settings['product_ids']) && $store->products()->whereIn('id', $settings['product_ids'])->count() !== count($settings['product_ids'])) {
                        throw ValidationException::withMessages(['pages' => 'Choose products belonging to this store.']);
                    }
                    PageSection::create(['store_id' => $store->id, 'configuration_id' => $draft->id, 'page_version_id' => $version->id, 'section_template_id' => $template->id, 'stable_key' => $section['stable_key'] ?? (string) Str::uuid(), 'position' => $position, 'enabled' => $section['enabled'] ?? true, 'settings' => $section['settings'] ?? [], 'source' => $section['source'] ?? [], 'responsive' => $section['responsive'] ?? [], 'visible_from' => $section['visible_from'] ?? null, 'visible_until' => $section['visible_until'] ?? null]);
                }
            }
            if (! $draft->pages()->whereIn('id', $kept)->where('slug', '__home__')->exists()) {
                throw ValidationException::withMessages(['pages' => 'The homepage cannot be deleted.']);
            }
            $draft->pages()->whereNotIn('id', $kept)->get()->each(function ($version): void {
                $version->sections()->delete();
                $version->delete();
            });
            $draft->redirects()->whereNotIn('target_page_id', $draft->pages()->pluck('storefront_page_id'))->delete();
            $draft->redirects()->whereIn('from_slug', $draft->pages()->pluck('slug'))->delete();
            foreach ($data['menus'] ?? [] as $menuData) {
                $menu = NavigationMenu::updateOrCreate(['store_id' => $store->id, 'configuration_id' => $draft->id, 'key' => $menuData['key']], ['name' => $menuData['name'], 'placement' => []]);
                $menu->items()->update(['parent_id' => null]);
                $menu->items()->delete();
                foreach ($menuData['items'] ?? [] as $position => $item) {
                    $this->addMenuItem($store, $draft, $menu, $item, $position);
                }
            }
            $draft->menus()->whereNotIn('key', collect($data['menus'] ?? [])->pluck('key'))->get()->each(function ($menu): void {
                $menu->items()->update(['parent_id' => null]);
                $menu->items()->delete();
                $menu->delete();
            });
            $assetIds = app(ThemeAssetService::class)->referencedAssetIds($draft->refresh());
            if (ThemeAsset::where('store_id', $store->id)->whereIn('id', $assetIds)->where('processing_status', 'ready')->count() !== count($assetIds)) {
                throw ValidationException::withMessages(['assets' => 'Select images from this store’s private media library.']);
            }
            $draft->assets()->syncWithPivotValues($assetIds, ['store_id' => $store->id]);

            return $draft->refresh();
        }, 3);
    }

    private function addMenuItem(Store $store, ThemeConfiguration $draft, NavigationMenu $menu, array $item, int $position, ?int $parentId = null, int $depth = 1): void
    {
        abort_if($depth > 3, 422);
        $type = $item['target_type'];
        $target = $item['target'];
        if ($type === 'page') {
            abort_unless(StorefrontPage::where('store_id', $store->id)->whereKey($target['id'] ?? 0)->exists(), 422);
        } elseif ($type === 'product') {
            abort_unless($store->products()->whereKey($target['id'] ?? 0)->exists(), 422);
        } elseif ($type === 'category') {
            abort_unless($store->categories()->whereKey($target['id'] ?? 0)->exists(), 422);
        } elseif ($type === 'route') {
            abort_unless(in_array($target['name'] ?? '', ['home', 'products', 'cart', 'journal'], true), 422);
        } elseif ($type === 'external') {
            abort_unless(filter_var($target['url'] ?? '', FILTER_VALIDATE_URL) && str_starts_with($target['url'], 'https://'), 422);
        } elseif ($type === 'email') {
            abort_unless(filter_var($target['value'] ?? '', FILTER_VALIDATE_EMAIL), 422);
        } elseif ($type === 'phone') {
            abort_unless(preg_match('/^\+?[0-9 ()-]{6,30}$/', $target['value'] ?? ''), 422);
        } else {
            abort(422);
        }
        $created = NavigationMenuItem::create(['store_id' => $store->id, 'configuration_id' => $draft->id, 'navigation_menu_id' => $menu->id, 'parent_id' => $parentId, 'label' => $item['label'], 'position' => $position, 'enabled' => $item['enabled'] ?? true, 'target_type' => $type, 'target' => $target, 'open_in_new_tab' => $item['open_in_new_tab'] ?? false]);
        foreach ($item['children'] ?? [] as $childPosition => $child) {
            $this->addMenuItem($store, $draft, $menu, $child, $childPosition, $created->id, $depth + 1);
        }
    }
}
