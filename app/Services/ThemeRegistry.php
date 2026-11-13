<?php

namespace App\Services;

use App\Models\StoreType;
use App\Models\Theme;
use Database\Seeders\ThemeSeeder;
use Illuminate\Support\Facades\DB;

class ThemeRegistry
{
    public const RENDERERS = ['commerce', 'restaurant'];

    public const SECTIONS = [
        'hero' => ['Hero', []], 'slider' => ['Banner Carousel', []],
        'featured_products' => ['Featured products', ['catalog']],
        'categories' => ['Categories', ['catalog']],
        'bestsellers' => ['Bestselling products', ['catalog']],
        'new_arrivals' => ['New arrivals', ['catalog']],
        'promotion' => ['Promotional banner', []],
        'testimonials' => ['Customer testimonials', ['catalog']],
        'gallery' => ['Image gallery', []], 'text_image' => ['Text and image', []],
        'contact' => ['Contact information', []], 'custom_content' => ['Custom content', []],
        'restaurant_menu' => ['Restaurant menu', ['catalog']],
        'restaurant_offers' => ['Restaurant offers', ['marketing']],
        'faq' => ['Frequently asked questions', ['content']],
    ];

    public function seedDefaults(): void
    {
        app(ThemeSeeder::class)->seedCatalog();
    }

    public function defaultFor(StoreType $type): Theme
    {
        $theme = Theme::query()->whereHas('storeTypes', fn ($query) => $query->whereKey($type->id))
            ->where('status', 'available')->whereHas('family', fn ($query) => $query->where('is_available', true))
            ->where('id', DB::table('store_type_theme_defaults')->where('store_type_id', $type->id)->value('theme_id'))->first();
        if (! $theme) {
            $this->seedDefaults();
            $theme = Theme::query()->where('id', DB::table('store_type_theme_defaults')->where('store_type_id', $type->id)->value('theme_id'))->firstOrFail();
        }

        return $theme;
    }
}
