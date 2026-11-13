<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StorefrontPageVersion;
use App\Models\ThemeConfiguration;

class PublishedThemeResolver
{
    public function configuration(Store $store): ?ThemeConfiguration
    {
        $key = 'published_theme_'.$store->id;
        if (request()->attributes->has($key)) {
            return request()->attributes->get($key);
        }
        $state = $store->storefrontState()->first();
        if (! $state) {
            return null;
        }

        $configuration = ThemeConfiguration::query()->where('store_id', $store->id)->where('state', 'sealed')
            ->with(['installation.theme.family', 'pages.sections.template', 'menus.items'])->find($state->published_configuration_id);
        request()->attributes->set($key, $configuration);

        return $configuration;
    }

    public function presentation(Store $store, ?ThemeConfiguration $configuration = null): ?array
    {
        $configuration ??= $this->configuration($store);
        if (! $configuration) {
            return null;
        }
        abort_unless($configuration->store_id === $store->id && $configuration->state === 'sealed', 404);
        $allItems = $configuration->menus->flatMap(fn ($menu) => $menu->items);
        $productIds = $allItems->where('target_type', 'product')->pluck('target')->pluck('id')->filter()->unique()->all();
        $categoryIds = $allItems->where('target_type', 'category')->pluck('target')->pluck('id')->filter()->unique()->all();
        $products = $store->products()->whereIn('id', $productIds)->where('status', 'published')->pluck('slug', 'id');
        $categories = $store->categories()->whereIn('id', $categoryIds)->where('active', true)->pluck('id')->flip();
        $menus = [];
        foreach ($configuration->menus as $menu) {
            $menus[$menu->key] = $this->menuItems($store, $configuration, $menu->items, $products, $categories);
        }

        return ['id' => $configuration->id, 'theme' => $configuration->installation->theme->only(['name', 'renderer_key', 'version']) + ['slug' => $configuration->installation->theme->family->slug],
            'tokens' => $configuration->tokens, 'system_layouts' => $configuration->system_layouts, 'menus' => $menus,
            'pages' => $configuration->pages->filter(fn ($page) => $page->visibility === 'published' && (! $page->visible_from || $page->visible_from->isPast()))->map(fn ($page) => ['title' => $page->title, 'slug' => $page->slug])->values()->all()];
    }

    public function previewPresentation(Store $store, array $snapshot): array
    {
        $configuration = new ThemeConfiguration(['tokens' => $snapshot['tokens']]);
        $configuration->setRelation('pages', collect($snapshot['pages'])->map(fn (array $page) => new StorefrontPageVersion([
            'storefront_page_id' => $page['page_id'] ?? null,
            'title' => $page['title'],
            'slug' => $page['slug'],
            'visibility' => $page['visibility'],
            'visible_from' => $page['visible_from'] ?? null,
        ])));

        $items = collect($snapshot['menus'] ?? [])->flatMap(fn (array $menu) => $this->flattenPreviewItems($menu['items'] ?? []));
        $productIds = $items->where('target_type', 'product')->pluck('target')->pluck('id')->filter()->unique()->all();
        $categoryIds = $items->where('target_type', 'category')->pluck('target')->pluck('id')->filter()->unique()->all();
        $products = $store->products()->whereIn('id', $productIds)->where('status', 'published')->pluck('slug', 'id');
        $categories = $store->categories()->whereIn('id', $categoryIds)->where('active', true)->pluck('id')->flip();

        $menus = [];
        foreach ($snapshot['menus'] ?? [] as $menu) {
            $menus[$menu['key']] = $this->previewMenuItems($store, $configuration, $menu['items'] ?? [], $products, $categories);
        }

        return ['tokens' => $snapshot['tokens'], 'menus' => $menus];
    }

    private function flattenPreviewItems(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            $result[] = $item;
            array_push($result, ...$this->flattenPreviewItems($item['children'] ?? []));
        }

        return $result;
    }

    private function previewMenuItems(Store $store, ThemeConfiguration $configuration, array $items, $products, $categories): array
    {
        $result = [];
        foreach ($items as $item) {
            if (($item['enabled'] ?? true) === false) {
                continue;
            }
            $target = (object) ['target_type' => $item['target_type'], 'target' => $item['target']];
            $href = $this->menuUrl($store, $configuration, $target, $products, $categories);
            if ($href === null) {
                continue;
            }
            $result[] = [
                'label' => $item['label'], 'href' => $href,
                'external' => $item['target_type'] === 'external', 'new_tab' => $item['open_in_new_tab'] ?? false,
                'children' => $this->previewMenuItems($store, $configuration, $item['children'] ?? [], $products, $categories),
            ];
        }

        return $result;
    }

    private function menuItems(Store $store, ThemeConfiguration $configuration, $items, $products, $categories, ?int $parentId = null): array
    {
        return $items->filter(fn ($item) => $item->enabled && $item->parent_id === $parentId)->sortBy('position')->map(function ($item) use ($store, $configuration, $items, $products, $categories) {
            return ['label' => $item->label, 'href' => $this->menuUrl($store, $configuration, $item, $products, $categories),
                'external' => $item->target_type === 'external', 'new_tab' => $item->open_in_new_tab,
                'children' => $this->menuItems($store, $configuration, $items, $products, $categories, $item->id)];
        })->filter(fn ($item) => $item['href'])->values()->all();
    }

    private function menuUrl(Store $store, ThemeConfiguration $configuration, $item, $products, $categories): ?string
    {
        $target = $item->target ?? [];

        return match ($item->target_type) {
            'route' => match ($target['name'] ?? '') {
                'home' => route('shop.home', $store->slug), 'products' => route('shop.products', $store->slug),
                'cart' => route('shop.cart', $store->slug), 'journal' => route('shop.content', $store->slug), default => null,
            },
            'page' => ($page = $configuration->pages->firstWhere('storefront_page_id', $target['id'] ?? null)) && $page->visibility === 'published' && (! $page->visible_from || $page->visible_from->isPast()) ? route('shop.page', [$store->slug, $page->slug]) : null,
            'product' => isset($products[$target['id'] ?? 0]) ? route('shop.product', [$store->slug, $products[$target['id']]]) : null,
            'category' => isset($categories[$target['id'] ?? 0]) ? route('shop.products', [$store->slug, 'category' => $target['id']]) : null,
            'external' => filter_var($target['url'] ?? '', FILTER_VALIDATE_URL) && str_starts_with($target['url'], 'https://') ? $target['url'] : null,
            'email' => filter_var($target['value'] ?? '', FILTER_VALIDATE_EMAIL) ? 'mailto:'.$target['value'] : null,
            'phone' => preg_match('/^\+?[0-9 ()-]{6,30}$/', $target['value'] ?? '') ? 'tel:'.preg_replace('/[^+0-9]/', '', $target['value']) : null,
            default => null,
        };
    }
}
