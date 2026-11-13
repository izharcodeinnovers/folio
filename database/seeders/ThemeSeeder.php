<?php

namespace Database\Seeders;

use App\Models\SectionTemplate;
use App\Models\StoreType;
use App\Models\Theme;
use App\Models\ThemeFamily;
use App\Services\ThemeRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ThemeSeeder extends Seeder
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private const THEMES = [
        'commerce' => [
            'name' => 'Commerce',
            'description' => 'A balanced storefront for broad product catalogs.',
            'renderer' => 'commerce',
            'tokens' => ['primary' => '#285747', 'secondary' => '#8da998', 'surface' => '#f0f4ef', 'font' => 'system', 'radius' => 'rounded', 'header_layout' => 'standard', 'footer_layout' => 'columns', 'button_style' => 'solid', 'product_ratio' => 'square', 'grid_density' => 'comfortable'],
            'home' => [
                ['key' => 'hero', 'settings' => ['layout' => 'split', 'alignment' => 'left', 'spacing' => 'large', 'button_label' => 'Shop the collection']],
                ['key' => 'categories', 'settings' => ['title' => 'Shop by category', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium']],
                ['key' => 'featured_products', 'settings' => ['title' => 'Featured products', 'columns' => 4, 'limit' => 8, 'spacing' => 'large']],
                ['key' => 'new_arrivals', 'settings' => ['title' => 'Just added', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium']],
                ['key' => 'bestsellers', 'settings' => ['title' => 'Customer favorites', 'columns' => 4, 'limit' => 4, 'spacing' => 'medium']],
            ],
        ],
        'grocery' => [
            'name' => 'Grocery',
            'description' => 'A fresh, fast layout for everyday essentials and food shops.',
            'renderer' => 'commerce',
            'tokens' => ['primary' => '#356044', 'secondary' => '#9cb77b', 'surface' => '#f0f4e9', 'font' => 'system', 'radius' => 'soft', 'header_layout' => 'standard', 'footer_layout' => 'columns', 'button_style' => 'solid', 'product_ratio' => 'square', 'grid_density' => 'compact'],
            'home' => [
                ['key' => 'hero', 'settings' => ['layout' => 'split', 'alignment' => 'left', 'spacing' => 'medium', 'button_label' => 'Shop fresh']],
                ['key' => 'categories', 'settings' => ['title' => 'Browse the aisles', 'layout' => 'grid', 'columns' => 5, 'limit' => 12, 'spacing' => 'small']],
                ['key' => 'featured_products', 'settings' => ['title' => 'Fresh picks', 'columns' => 5, 'limit' => 10, 'spacing' => 'medium']],
                ['key' => 'bestsellers', 'settings' => ['title' => 'Popular this week', 'columns' => 5, 'limit' => 10, 'spacing' => 'medium']],
                ['key' => 'promotion', 'settings' => ['title' => 'Good food, delivered', 'layout' => 'split', 'spacing' => 'medium']],
            ],
        ],
        'fashion' => [
            'name' => 'Fashion',
            'description' => 'An editorial storefront for apparel, accessories, and collections.',
            'renderer' => 'commerce',
            'tokens' => ['primary' => '#4b3935', 'secondary' => '#a78778', 'surface' => '#f5efeb', 'font' => 'serif', 'radius' => 'sharp', 'header_layout' => 'centered', 'footer_layout' => 'columns', 'button_style' => 'outline', 'product_ratio' => 'portrait', 'grid_density' => 'comfortable'],
            'home' => [
                ['key' => 'hero', 'settings' => ['layout' => 'standard', 'alignment' => 'center', 'spacing' => 'large', 'button_label' => 'Discover the collection']],
                ['key' => 'categories', 'settings' => ['title' => 'Explore the collection', 'layout' => 'split', 'columns' => 3, 'limit' => 6, 'spacing' => 'large']],
                ['key' => 'new_arrivals', 'settings' => ['title' => 'The latest edit', 'layout' => 'standard', 'columns' => 4, 'limit' => 8, 'spacing' => 'large']],
                ['key' => 'promotion', 'settings' => ['title' => 'Made to be worn', 'layout' => 'split', 'alignment' => 'center', 'spacing' => 'large']],
                ['key' => 'testimonials', 'settings' => ['title' => 'Notes from our customers', 'spacing' => 'large']],
            ],
        ],
        'electronics' => [
            'name' => 'Electronics',
            'description' => 'A clear product-first layout for technology and accessories.',
            'renderer' => 'commerce',
            'tokens' => ['primary' => '#334d70', 'secondary' => '#6685a8', 'surface' => '#edf2f7', 'font' => 'sans', 'radius' => 'sharp', 'header_layout' => 'standard', 'footer_layout' => 'columns', 'button_style' => 'solid', 'product_ratio' => 'landscape', 'grid_density' => 'compact'],
            'home' => [
                ['key' => 'hero', 'settings' => ['layout' => 'split', 'alignment' => 'left', 'spacing' => 'medium', 'button_label' => 'Explore technology']],
                ['key' => 'categories', 'settings' => ['title' => 'Shop by department', 'layout' => 'grid', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium']],
                ['key' => 'featured_products', 'settings' => ['title' => 'Featured technology', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium']],
                ['key' => 'bestsellers', 'settings' => ['title' => 'Top rated and popular', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium']],
                ['key' => 'faq', 'settings' => ['title' => 'Common questions', 'spacing' => 'medium']],
            ],
        ],
        'furniture' => [
            'name' => 'Furniture',
            'description' => 'A warm, spacious layout for furniture and home goods.',
            'renderer' => 'commerce',
            'tokens' => ['primary' => '#635747', 'secondary' => '#a99a80', 'surface' => '#f2ede5', 'font' => 'serif', 'radius' => 'soft', 'header_layout' => 'standard', 'footer_layout' => 'columns', 'button_style' => 'outline', 'product_ratio' => 'landscape', 'grid_density' => 'comfortable'],
            'home' => [
                ['key' => 'hero', 'settings' => ['layout' => 'split', 'alignment' => 'left', 'spacing' => 'large', 'button_label' => 'Find your space']],
                ['key' => 'categories', 'settings' => ['title' => 'Rooms and collections', 'layout' => 'split', 'columns' => 3, 'limit' => 6, 'spacing' => 'large']],
                ['key' => 'featured_products', 'settings' => ['title' => 'Considered pieces', 'layout' => 'standard', 'columns' => 3, 'limit' => 6, 'spacing' => 'large']],
                ['key' => 'text_image', 'settings' => ['title' => 'Designed for everyday living', 'layout' => 'split', 'spacing' => 'large']],
                ['key' => 'gallery', 'settings' => ['title' => 'A little inspiration', 'spacing' => 'large']],
            ],
        ],
        'kids' => [
            'name' => 'Kids',
            'description' => 'A playful, easy-to-browse storefront for children and families.',
            'renderer' => 'commerce',
            'tokens' => ['primary' => '#664d86', 'secondary' => '#e39a66', 'surface' => '#f4f0f7', 'font' => 'sans', 'radius' => 'soft', 'header_layout' => 'centered', 'footer_layout' => 'standard', 'button_style' => 'solid', 'product_ratio' => 'square', 'grid_density' => 'comfortable'],
            'home' => [
                ['key' => 'hero', 'settings' => ['layout' => 'standard', 'alignment' => 'center', 'spacing' => 'large', 'button_label' => 'Find something fun']],
                ['key' => 'categories', 'settings' => ['title' => 'Little adventures start here', 'columns' => 3, 'limit' => 6, 'spacing' => 'medium']],
                ['key' => 'new_arrivals', 'settings' => ['title' => 'New for curious minds', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium']],
                ['key' => 'featured_products', 'settings' => ['title' => 'Family favorites', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium']],
                ['key' => 'testimonials', 'settings' => ['title' => 'Happy families', 'spacing' => 'medium']],
            ],
        ],
        'restaurant' => [
            'name' => 'Restaurant',
            'description' => 'A menu-led layout for restaurants, cafes, and food service.',
            'renderer' => 'restaurant',
            'tokens' => ['primary' => '#8b482d', 'secondary' => '#bc7b4f', 'surface' => '#f7f1e8', 'font' => 'serif', 'radius' => 'soft', 'header_layout' => 'centered', 'footer_layout' => 'standard', 'button_style' => 'solid', 'product_ratio' => 'square', 'grid_density' => 'comfortable'],
            'home' => [
                ['key' => 'hero', 'settings' => ['layout' => 'split', 'alignment' => 'center', 'spacing' => 'large', 'button_label' => 'View the menu']],
                ['key' => 'restaurant_menu', 'settings' => ['title' => 'Our menu', 'columns' => 2, 'limit' => 12, 'spacing' => 'medium']],
                ['key' => 'restaurant_offers', 'settings' => ['title' => 'Today at our table', 'columns' => 3, 'limit' => 3, 'spacing' => 'medium']],
                ['key' => 'testimonials', 'settings' => ['title' => 'Guests say it best', 'spacing' => 'large']],
                ['key' => 'contact', 'settings' => ['title' => 'Visit us', 'spacing' => 'large']],
            ],
        ],
        'manti' => [
            'name' => 'Manti',
            'description' => 'A cozy, story-led restaurant layout centered on the menu and visits.',
            'renderer' => 'restaurant',
            'tokens' => ['primary' => '#713c31', 'secondary' => '#d19b69', 'surface' => '#fbf4e9', 'font' => 'serif', 'radius' => 'soft', 'header_layout' => 'centered', 'footer_layout' => 'columns', 'button_style' => 'outline', 'product_ratio' => 'square', 'grid_density' => 'comfortable'],
            'home' => [
                ['key' => 'hero', 'settings' => ['layout' => 'standard', 'alignment' => 'center', 'spacing' => 'large', 'button_label' => 'See what is cooking']],
                ['key' => 'text_image', 'settings' => ['title' => 'Made with care, shared together', 'layout' => 'split', 'spacing' => 'large']],
                ['key' => 'restaurant_menu', 'settings' => ['title' => 'From our kitchen', 'columns' => 2, 'limit' => 10, 'spacing' => 'large']],
                ['key' => 'restaurant_offers', 'settings' => ['title' => 'A little something extra', 'columns' => 3, 'limit' => 3, 'spacing' => 'medium']],
                ['key' => 'contact', 'settings' => ['title' => 'Come by and say hello', 'spacing' => 'large']],
            ],
        ],
    ];

    /**
     * @var array<string, array<string, mixed>>
     */
    private const SECTION_DEFAULTS = [
        'hero' => ['title' => '', 'layout' => 'split', 'spacing' => 'large', 'alignment' => 'left', 'button_link' => '/products'],
        'slider' => [
            'title' => 'Banner Carousel', 'layout' => 'standard', 'spacing' => 'medium', 'items' => [],
            'autoplay' => true, 'autoplay_speed' => 5000, 'transition' => 'fade', 'transition_duration' => 650,
            'show_arrows' => true, 'show_dots' => true, 'infinite_loop' => true,
            'desktop_height' => 520, 'mobile_height' => 420, 'full_width' => false,
        ],
        'featured_products' => ['title' => 'Featured products', 'layout' => 'grid', 'columns' => 4, 'limit' => 8, 'spacing' => 'large'],
        'categories' => ['title' => 'Explore categories', 'layout' => 'standard', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium'],
        'bestsellers' => ['title' => 'Bestsellers', 'layout' => 'grid', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium'],
        'new_arrivals' => ['title' => 'New arrivals', 'layout' => 'grid', 'columns' => 4, 'limit' => 8, 'spacing' => 'medium'],
        'promotion' => ['layout' => 'split', 'spacing' => 'large'],
        'testimonials' => ['title' => 'Customer testimonials', 'columns' => 3, 'spacing' => 'large'],
        'gallery' => ['title' => 'Gallery', 'layout' => 'grid', 'columns' => 3, 'spacing' => 'large'],
        'text_image' => ['layout' => 'split', 'spacing' => 'large'],
        'contact' => ['spacing' => 'large'],
        'custom_content' => ['layout' => 'split', 'spacing' => 'medium'],
        'restaurant_menu' => ['title' => 'Menu', 'layout' => 'split', 'columns' => 2, 'limit' => 12, 'spacing' => 'medium'],
        'restaurant_offers' => ['title' => 'Current offers', 'columns' => 3, 'limit' => 3, 'spacing' => 'medium'],
        'faq' => ['title' => 'Frequently asked questions', 'spacing' => 'medium'],
    ];

    public function run(): void
    {
        $this->call(StoreTypeSeeder::class);
        $this->seedCatalog();
    }

    public function seedCatalog(): void
    {
        DB::transaction(function (): void {
            $themes = [];

            foreach (self::THEMES as $slug => $definition) {
                $family = ThemeFamily::updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $definition['name'], 'description' => $definition['description'], 'is_available' => true],
                );
                $theme = Theme::firstOrNew(['theme_family_id' => $family->id, 'version' => '1.0.0']);
                $theme->fill([
                    'name' => $definition['name'],
                    'renderer_key' => $definition['renderer'],
                    'schema_version' => 1,
                    'default_tokens' => $definition['tokens'],
                    'default_blueprint' => app(ThemeCustomizationSeeder::class)->defaults($slug, $definition['home']) + [
                        'menus' => ['header', 'footer'],
                        'system_layouts' => ['header' => $definition['tokens']['header_layout'], 'footer' => $definition['tokens']['footer_layout']],
                    ],
                    'status' => 'available',
                ]);
                $theme->released_at ??= now();
                $theme->save();
                $themes[$slug] = $theme;
            }

            $templates = [];
            foreach (ThemeRegistry::SECTIONS as $key => [$name, $modules]) {
                $template = SectionTemplate::updateOrCreate(
                    ['key' => $key, 'version' => 1],
                    [
                        'name' => $name,
                        'description' => $this->sectionDescription($key),
                        'renderer_key' => $key,
                        'schema_version' => 1,
                        'field_schema' => $this->fieldSchema($key),
                        'default_settings' => self::SECTION_DEFAULTS[$key] ?? [],
                        'supported_page_kinds' => ['home', 'custom', 'journal'],
                        'required_modules' => $modules,
                        'status' => 'available',
                    ],
                );
                $templates[$key] = $template;
            }

            $storeTypes = StoreType::query()->get()->keyBy('slug');
            $compatibility = [
                'restaurant' => ['restaurant', 'manti'],
                'grocery' => ['grocery', 'commerce'],
                'fashion' => ['fashion', 'commerce'],
                'electronics' => ['electronics', 'commerce'],
            ];

            foreach ($storeTypes as $type) {
                $compatibleThemes = $compatibility[$type->slug] ?? ['commerce', 'fashion', 'furniture', 'kids'];
                foreach ($compatibleThemes as $slug) {
                    $themes[$slug]->storeTypes()->syncWithoutDetaching([$type->id]);
                }
                DB::table('store_type_theme_defaults')->insertOrIgnore([
                    'store_type_id' => $type->id,
                    'theme_id' => $themes[$compatibleThemes[0]]->id,
                ]);

                foreach ($templates as $key => $template) {
                    if (! str_starts_with($key, 'restaurant_') || $type->slug === 'restaurant') {
                        $template->storeTypes()->syncWithoutDetaching([$type->id]);
                    }
                }
            }

            foreach (self::THEMES as $slug => $definition) {
                foreach ($templates as $key => $template) {
                    if (str_starts_with($key, 'restaurant_') && ! in_array($slug, ['restaurant', 'manti'], true)) {
                        continue;
                    }

                    DB::table('theme_section_template')->updateOrInsert(
                        ['theme_id' => $themes[$slug]->id, 'section_template_id' => $template->id],
                        ['allowed_layouts' => json_encode($this->allowedLayouts($slug, $key), JSON_THROW_ON_ERROR)],
                    );
                }
            }
        });
    }

    /** @return array<string, string> */
    private function fieldSchema(string $key): array
    {
        $schema = ['title' => 'string', 'eyebrow' => 'string', 'description' => 'string', 'layout' => 'select', 'spacing' => 'select', 'alignment' => 'select'];

        if (in_array($key, ['hero', 'slider', 'promotion', 'text_image', 'gallery', 'custom_content'], true)) {
            $schema['image_asset_id'] = 'asset';
            $schema['button_label'] = 'string';
            $schema['button_link'] = 'url_or_path';
        }

        if (in_array($key, ['featured_products', 'new_arrivals', 'bestsellers', 'restaurant_menu', 'categories'], true)) {
            $schema['columns'] = 'integer';
            $schema['limit'] = 'integer';
            if ($key !== 'categories') {
                $schema['category_id'] = 'category';
                $schema['product_ids'] = 'products';
            }
        }

        if (in_array($key, ['slider', 'gallery', 'faq'], true)) {
            $schema['items'] = 'repeater';
        }

        if ($key === 'slider') {
            $schema += [
                'autoplay' => 'boolean', 'autoplay_speed' => 'integer', 'transition' => 'select',
                'transition_duration' => 'integer', 'show_arrows' => 'boolean', 'show_dots' => 'boolean',
                'infinite_loop' => 'boolean', 'desktop_height' => 'integer', 'mobile_height' => 'integer',
                'full_width' => 'boolean',
            ];
        }

        return $schema;
    }

    private function sectionDescription(string $key): string
    {
        return match ($key) {
            'slider' => 'Responsive banner carousel with editable slides, images, calls to action, and playback controls.',
            'categories' => 'Browse active store categories with theme-specific columns and item limits.',
            'featured_products' => 'Show featured products from this store, optionally filtered by category or selected products.',
            'bestsellers' => 'Rank published products using paid order quantities.',
            'new_arrivals' => 'Show recently added published products from this store.',
            'restaurant_menu' => 'Present published menu products for a restaurant storefront.',
            'restaurant_offers' => 'Show active store offers while they are valid.',
            default => $this->sectionName($key).' section with configurable content and presentation.',
        };
    }

    private function sectionName(string $key): string
    {
        return ThemeRegistry::SECTIONS[$key][0] ?? 'Storefront';
    }

    /** @return list<string> */
    private function allowedLayouts(string $theme, string $section): array
    {
        if ($section === 'hero') {
            return in_array($theme, ['fashion', 'furniture', 'restaurant', 'manti'], true) ? ['standard', 'split'] : ['standard', 'split', 'grid'];
        }

        if (in_array($section, ['categories', 'featured_products', 'bestsellers', 'new_arrivals', 'restaurant_menu'], true)) {
            return in_array($theme, ['grocery', 'electronics'], true) ? ['standard', 'grid'] : ['standard', 'split', 'grid'];
        }

        return ['standard', 'split', 'grid'];
    }
}
