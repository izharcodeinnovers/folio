<?php

namespace App\Services;

use App\Models\Theme;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class PublicThemePreview
{
    /** @return list<string> */
    public function images(Theme $theme): array
    {
        $blueprint = $theme->default_blueprint ?? [];
        $images = collect($blueprint['media'] ?? [])->flatten()
            ->merge(collect($blueprint['sample_catalog']['categories'] ?? [])->pluck('image'));

        return $images->filter(fn ($name) => is_string($name)
            && preg_match('/^[a-z0-9-]+\.jpg$/', $name)
            && is_file(database_path('seeders/assets/themes/'.$name)))->unique()->values()->all();
    }

    public function imageUrl(Theme $theme, string $filename): string
    {
        return route('themes.media', ['slug' => $theme->family->slug, 'filename' => $filename, 'version' => $theme->version]);
    }

    /** @return array<string, mixed> */
    public function card(Theme $theme): array
    {
        $images = $this->images($theme);

        return [
            'id' => $theme->id, 'slug' => $theme->family->slug, 'name' => $theme->name,
            'version' => $theme->version, 'description' => $theme->family->description,
            'thumbnail' => isset($images[0]) ? $this->imageUrl($theme, $images[0]) : null,
            'store_types' => $theme->storeTypes->map->only(['slug', 'name'])->values()->all(),
            'colors' => Arr::only($theme->default_tokens ?? [], ['primary', 'secondary', 'surface']),
            'details_url' => route('themes.show', ['slug' => $theme->family->slug, 'version' => $theme->version]),
            'preview_url' => route('themes.preview', ['slug' => $theme->family->slug, 'version' => $theme->version]),
            'frame_url' => route('themes.frame', ['slug' => $theme->family->slug, 'version' => $theme->version]),
            'sections' => $theme->sectionTemplates->where('status', 'available')->pluck('name')->values()->all(),
        ];
    }

    /** Public demos use catalogue defaults only; no store installations or vendor assets are read.
     * @return array<string, mixed>
     */
    public function render(Theme $theme): array
    {
        $blueprint = $theme->default_blueprint ?? [];
        $profile = $blueprint['sample_catalog'] ?? [];
        $media = [];
        foreach ($this->images($theme) as $filename) {
            $media[$filename] = $this->imageUrl($theme, $filename);
        }
        $categories = [];
        $products = [];
        foreach ($profile['categories'] ?? [] as $name => $definition) {
            $categoryId = count($categories) + 1;
            $categories[] = ['id' => $categoryId, 'name' => $name, 'description' => $definition['description'] ?? '', 'image_url' => $media[$definition['image'] ?? ''] ?? null];
            foreach ($definition['products'] ?? [] as [$productName, $price, $description]) {
                $id = count($products) + 1;
                $products[] = ['id' => $id, 'slug' => Str::slug($productName), 'name' => $productName,
                    'description' => $description, 'category_id' => $categoryId, 'category' => ['name' => $name], 'image_url' => $media[$definition['image'] ?? ''] ?? null,
                    'variants' => [['id' => $id, 'name' => 'Standard', 'price_minor' => $price, 'on_hand' => 20, 'reserved' => 0]],
                ];
            }
        }
        $templates = $theme->sectionTemplates->where('status', 'available')->keyBy('key');
        $sections = [];
        foreach ($blueprint['home'] ?? [] as $index => $definition) {
            $key = is_string($definition) ? $definition : ($definition['key'] ?? '');
            $template = $templates->get($key);
            if (! $template || ! isset(ThemeRegistry::SECTIONS[$key])) {
                continue;
            }
            $settings = $this->withoutPrivateReferences(array_replace($template->default_settings ?? [], is_array($definition) ? ($definition['settings'] ?? []) : []));
            foreach ($blueprint['media'][$key] ?? [] as $imageIndex => $filename) {
                if (! isset($media[$filename])) {
                    continue;
                }
                if (in_array($key, ['gallery', 'slider'], true)) {
                    $settings['items'][$imageIndex]['image_asset_id'] = $filename;
                } else {
                    $settings['image_asset_id'] = $filename;
                }
            }
            $data = match ($key) {
                'categories' => ['categories' => array_slice($categories, 0, $settings['limit'] ?? 24)],
                'featured_products', 'new_arrivals', 'bestsellers', 'restaurant_menu' => ['products' => array_slice($products, 0, $settings['limit'] ?? 8)],
                'testimonials' => ['reviews' => [['id' => 1, 'rating' => 5, 'body' => 'Thoughtful details and beautiful quality. A lovely addition to our everyday.'], ['id' => 2, 'rating' => 5, 'body' => 'An easy experience from start to finish. We will be back.']]],
                'restaurant_offers' => ['offers' => [['id' => 1, 'code' => 'WELCOME', 'type' => 'percentage', 'value' => 10, 'minimum_minor' => 0]]],
                default => [],
            };
            $sections[] = ['id' => 'demo-'.$index, 'key' => $key, 'settings' => $settings, 'responsive' => [], 'data' => $data];
        }
        $menus = [
            ['label' => 'Home', 'href' => '#demo-home', 'children' => []],
            ['label' => $theme->renderer_key === 'restaurant' ? 'Our menu' : 'Shop the collection', 'href' => '/products', 'children' => []],
        ];

        return [
            'publicThemePreview' => true, 'preview' => true, 'demoMedia' => $media,
            'demoProducts' => $products, 'demoCategories' => $categories, 'sections' => $sections,
            'store' => ['name' => $profile['brand'] ?? $theme->name, 'slug' => 'theme-demo', 'theme' => $theme->family->slug,
                'currency' => 'USD', 'locale' => 'en', 'settings' => ['tagline' => $profile['tagline'] ?? $theme->family->description],
                'store_type' => ['slug' => $theme->renderer_key === 'restaurant' ? 'restaurant' : $theme->family->slug]],
            'previewTheme' => ['theme' => ['slug' => $theme->family->slug],
                'tokens' => Arr::except($theme->default_tokens ?? [], ['logo_asset_id', 'favicon_asset_id']),
                'menus' => ['header' => $menus, 'footer' => $menus]],
        ];
    }

    /** @param array<string|int, mixed> $values
     * @return array<string|int, mixed>
     */
    private function withoutPrivateReferences(array $values): array
    {
        foreach ($values as $key => $value) {
            if (str_ends_with((string) $key, '_asset_id') || in_array($key, ['product_ids', 'category_id'], true)) {
                unset($values[$key]);
            } elseif (is_array($value)) {
                $values[$key] = $this->withoutPrivateReferences($value);
            }
        }

        return $values;
    }
}
