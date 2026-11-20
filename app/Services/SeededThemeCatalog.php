<?php

namespace App\Services;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Store;
use App\Models\Theme;
use App\Models\ThemeConfiguration;
use Illuminate\Support\Str;

class SeededThemeCatalog
{
    public function isDemoStore(Store $store): bool
    {
        return $store->owner?->email === 'vendor@example.com'
            && $store->themePublications()->where('action', 'seed')->exists();
    }

    /** @return array{categories: list<Category>, products: list<Product>} */
    public function ensure(Store $store, Theme $theme): array
    {
        $categories = [];
        $products = [];
        $profile = $theme->default_blueprint['sample_catalog'];
        $themeSlug = $theme->family->slug;
        $restaurant = $theme->renderer_key === 'restaurant';

        foreach ($profile['categories'] as $name => $definition) {
            $slug = ($themeSlug === 'commerce' ? '' : $themeSlug.'-').Str::slug($name);
            $category = $store->categories()->firstOrCreate(['slug' => $slug], [
                'name' => $name, 'description' => $definition['description'], 'active' => false,
                'sample_theme_id' => $theme->id,
            ]);
            if ($category->sample_theme_id === null) {
                $category->update(['sample_theme_id' => $theme->id]);
            }
            $categories[] = $category;

            foreach ($definition['products'] as [$productName, $price, $description]) {
                $productSlug = 'demo-'.($themeSlug === 'commerce' ? '' : $themeSlug.'-').Str::slug($productName);
                $product = $store->products()->withTrashed()->firstOrCreate(['slug' => $productSlug], [
                    'category_id' => $category->id, 'name' => $productName, 'description' => $description,
                    'type' => 'physical', 'status' => 'draft', 'featured' => true,
                    'image_path' => app(ThemePresetMedia::class)->productImage($store, $definition['image']),
                    'seo_title' => $productName, 'seo_description' => $description,
                    'sample_theme_id' => $theme->id,
                ]);
                if ($product->trashed()) {
                    continue;
                }
                if ($product->sample_theme_id === null) {
                    $product->update(['sample_theme_id' => $theme->id]);
                }
                $product->categories()->syncWithoutDetaching([$category->id]);
                $products[] = $product;
                $variant = $product->variants()->firstOrCreate(['sku' => 'DEMO-'.strtoupper(substr(hash('sha256', $productSlug), 0, 12))], [
                    'store_id' => $store->id, 'name' => $restaurant ? 'Regular portion' : 'Standard',
                    'options' => [], 'price_minor' => $price, 'weight_grams' => 500,
                    'on_hand' => 30, 'reserved' => 0, 'reorder_point' => 5, 'active' => true,
                ]);
                if ($variant->wasRecentlyCreated) {
                    InventoryMovement::create([
                        'store_id' => $store->id, 'product_variant_id' => $variant->id,
                        'actor_id' => $store->user_id, 'quantity' => 30,
                        'reason' => 'Demo opening stock', 'operation_key' => 'demo-opening-'.$variant->id,
                    ]);
                }
            }
        }

        return ['categories' => $categories, 'products' => $products];
    }

    /** @return list<Category> */
    public function activate(Store $store, Theme $theme, ?ThemeConfiguration $draft = null): array
    {
        $store->refresh();
        $previousTheme = $store->storefrontState?->publishedConfiguration?->installation?->theme;
        if ($previousTheme && $previousTheme->id !== $theme->id) {
            $this->ensure($store, $previousTheme);
        }
        $previousProfile = $previousTheme?->default_blueprint['sample_catalog'] ?? null;
        $nextProfile = $theme->default_blueprint['sample_catalog'];
        if ($previousProfile) {
            $storeChanges = [];
            if ($store->name === $previousProfile['brand']) {
                $storeChanges['name'] = $nextProfile['brand'];
            }
            if (($store->settings['tagline'] ?? null) === $previousProfile['tagline']) {
                $storeChanges['settings'] = array_replace($store->settings ?? [], ['tagline' => $nextProfile['tagline']]);
            }
            if ($storeChanges !== []) {
                $store->update($storeChanges);
            }
            $home = $draft?->pages()->where('slug', '__home__')->first();
            if ($home?->title === $previousProfile['brand']) {
                $home->update(['title' => $store->name]);
            }
        }
        $catalog = $this->ensure($store, $theme);
        $store->categories()->whereNotNull('sample_theme_id')->where('sample_theme_id', '!=', $theme->id)->update(['active' => false]);
        $store->products()->whereNotNull('sample_theme_id')->where('sample_theme_id', '!=', $theme->id)->update(['status' => 'draft']);
        $store->categories()->where('sample_theme_id', $theme->id)->update(['active' => true]);
        $store->products()->where('sample_theme_id', $theme->id)->update(['status' => 'published']);

        $customer = $store->customers()->where('email', 'customer@example.com')->first();
        if ($customer) {
            foreach (array_slice($catalog['products'], 0, 3) as $product) {
                ProductReview::firstOrCreate(
                    ['store_id' => $store->id, 'customer_id' => $customer->id, 'product_id' => $product->id],
                    ['rating' => 5, 'body' => 'Sample review: '.$product->name.' was just what I was looking for. A lovely experience from ordering to delivery.', 'status' => 'approved'],
                );
            }
        }

        return $catalog['categories'];
    }

    public function restoreLegacyHomepage(Store $store, Theme $theme, ThemeConfiguration $draft): void
    {
        $home = $draft->pages()->where('slug', '__home__')->with('sections.template')->first();
        if (! $home) {
            return;
        }
        $sections = $home->sections->sortBy('position');
        $currentKeys = $sections->map(fn ($section) => $section->template->key)->values()->all();
        $expectedKeys = collect($theme->default_blueprint['home'] ?? [])->pluck('key')->all();
        $hero = $sections->first(fn ($section) => $section->template->key === 'hero');
        if ($currentKeys !== $expectedKeys && blank($hero?->settings['title'] ?? null)) {
            app(ThemeDraftService::class)->resetHomepageToThemeDefaults($store, $draft, $theme);
        }
    }

    /** @param list<Category> $categories */
    public function setCategoryNavigation(ThemeConfiguration $draft, array $categories, bool $populateWhenEmpty = true): void
    {
        $header = $draft->menus()->where('key', 'header')->first();
        if (! $header) {
            return;
        }
        $items = $header->items()->where('target_type', 'category')->get();
        $categoryIds = $items->pluck('target')->pluck('id')->filter()->all();
        $otherSampleIds = Category::where('store_id', $draft->store_id)->whereIn('id', $categoryIds)
            ->whereNotNull('sample_theme_id')->where('sample_theme_id', '!=', $draft->installation->theme_id)
            ->pluck('id')->all();
        if ($otherSampleIds === [] && ! $populateWhenEmpty) {
            return;
        }
        foreach ($items as $item) {
            if (in_array($item->target['id'] ?? null, $otherSampleIds, true)) {
                $item->delete();
            }
        }
        $existingIds = $header->items()->where('target_type', 'category')->get()->pluck('target')->pluck('id')->all();
        $position = (int) $header->items()->max('position') + 1;
        foreach ($categories as $category) {
            if (in_array($category->id, $existingIds, true)) {
                continue;
            }
            $header->items()->create([
                'store_id' => $draft->store_id, 'configuration_id' => $draft->id,
                'label' => $category->name, 'target_type' => 'category',
                'target' => ['id' => $category->id], 'position' => $position++, 'enabled' => true,
            ]);
        }
    }
}
