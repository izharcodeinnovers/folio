<?php

namespace App\Services;

use App\Models\ProductReview;
use App\Models\SectionTemplate;
use App\Models\Store;
use App\Models\ThemeConfiguration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SectionDataResolver
{
    public function page(Store $store, ThemeConfiguration $configuration, string $slug, bool $preview = false): ?array
    {
        abort_unless($configuration->store_id === $store->id && ($preview || $configuration->state === 'sealed'), 404);
        $page = $configuration->pages->firstWhere('slug', $slug);
        if (! $page || (! $preview && ($page->visibility !== 'published' || ($page->visible_from && $page->visible_from->isFuture())))) {
            return null;
        }
        $allowedTemplateIds = SectionTemplate::whereHas('storeTypes', fn ($query) => $query->whereKey($store->store_type_id))->pluck('id')->all();
        $sections = $page->sections->filter(fn ($section) => $preview || ($section->enabled && (! $section->visible_from || $section->visible_from->isPast()) && (! $section->visible_until || $section->visible_until->isFuture())))->map(function ($section) use ($store, $allowedTemplateIds) {
            $key = $section->template->renderer_key;
            if (! isset(ThemeRegistry::SECTIONS[$key]) || ! in_array($section->template->id, $allowedTemplateIds, true)) {
                return null;
            }
            foreach ($section->template->required_modules as $module) {
                if (! app(StoreFeatures::class)->enabled($store, $module)) {
                    return null;
                }
            }
            $settings = $section->settings ?? [];
            $data = [];
            if (in_array($key, ['featured_products', 'new_arrivals', 'bestsellers', 'restaurant_menu'], true)) {
                $query = $store->products()->visibleOnStorefront()->with(['variants' => fn ($q) => $q->where('active', true), 'category:id,name']);
                if (isset($settings['category_id'])) {
                    $query->whereHas('categories', fn ($categories) => $categories->whereKey($settings['category_id']));
                }
                if (! empty($settings['product_ids'])) {
                    $query->whereIn('id', $settings['product_ids']);
                }
                if ($key === 'featured_products') {
                    $query->where('featured', true);
                } elseif ($key === 'bestsellers') {
                    $paidOrders = fn ($query) => $query->whereHas('order', fn ($order) => $order->where('payment_status', 'paid'));
                    $query->withSum(['orderLines as sales_count' => $paidOrders], 'quantity')
                        ->withSum(['directOrderLines as direct_sales_count' => $paidOrders], 'quantity')
                        ->orderByRaw('COALESCE(sales_count, 0) + COALESCE(direct_sales_count, 0) DESC');
                } else {
                    $query->latest();
                }
                $data['products'] = $query->limit(min(24, max(1, (int) ($settings['limit'] ?? 8))))->get();
                if ($data['products']->isEmpty()) {
                    return null;
                }
            } elseif ($key === 'restaurant_offers') {
                $data['offers'] = $store->coupons()->where('active', true)->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))->where(fn ($query) => $query->whereNull('usage_limit')->orWhereColumn('used', '<', 'usage_limit'))->limit(min(6, max(1, (int) ($settings['limit'] ?? 6))))->get(['id', 'code', 'type', 'value', 'minimum_minor']);
                if ($data['offers']->isEmpty()) {
                    return null;
                }
            } elseif ($key === 'categories') {
                $data['categories'] = $store->categories()->where('active', true)->orderBy('name')->orderBy('id')->limit(min(24, max(1, (int) ($settings['limit'] ?? 24))))->get(['id', 'name', 'slug', 'description']);
                if ($data['categories']->isEmpty()) {
                    return null;
                }
                $images = DB::table('category_product')->join('products', 'products.id', '=', 'category_product.product_id')
                    ->where('products.store_id', $store->id)->whereNull('products.deleted_at')->where('products.status', 'published')
                    ->where(fn ($query) => $query->whereIn('products.type', ['simple', 'downloadable', 'virtual'])
                        ->orWhereExists(fn ($variants) => $variants->selectRaw('1')->from('product_variants')
                            ->whereColumn('product_variants.product_id', 'products.id')->where('product_variants.active', true)))
                    ->whereIn('category_product.category_id', $data['categories']->pluck('id'))
                    ->whereNotNull('products.image_path')->orderBy('products.id')
                    ->get(['category_product.category_id', 'products.image_path'])
                    ->unique('category_id')->pluck('image_path', 'category_id');
                $data['categories']->each(function ($category) use ($images): void {
                    $category->image_url = isset($images[$category->id]) ? Storage::disk('public')->url($images[$category->id]) : null;
                });
            } elseif ($key === 'testimonials') {
                $data['reviews'] = ProductReview::where('store_id', $store->id)->where('status', 'approved')
                    ->whereHas('product', fn ($query) => $query->visibleOnStorefront())
                    ->limit(8)->get(['id', 'rating', 'body']);
                if ($data['reviews']->isEmpty()) {
                    return null;
                }
            } elseif ($key === 'faq' && empty($settings['items'])) {
                $data['faqs'] = $store->faqs()->where('active', true)->orderBy('position')->limit(20)->get(['id', 'question', 'answer']);
                if ($data['faqs']->isEmpty()) {
                    return null;
                }
            }

            return ['key' => $key, 'id' => $section->stable_key, 'settings' => $settings, 'responsive' => $section->responsive ?? [], 'data' => $data];
        })->filter()->values()->all();

        return ['title' => $page->title, 'slug' => $page->slug, 'seo_title' => $page->seo_title, 'seo_description' => $page->seo_description, 'robots_noindex' => $page->robots_noindex, 'sections' => $sections];
    }
}
