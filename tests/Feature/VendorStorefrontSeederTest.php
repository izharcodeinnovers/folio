<?php

use App\Models\StoreType;
use App\Models\Theme;
use App\Models\User;
use App\Services\CommerceService;
use App\Services\ProvisionTenant;
use App\Services\ThemeDraftService;
use App\Services\ThemePublicationService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ThemeSeeder;
use Database\Seeders\VendorStorefrontSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    Storage::fake('public');
});

it('seeds the default vendor with a live complete storefront and purchasable products', function () {
    $this->seed(DatabaseSeeder::class);

    $store = User::where('email', 'vendor@example.com')->firstOrFail()->store;
    $home = $this->get(route('shop.home', $store->slug))->assertOk();
    expect($home->inertiaProps('publishedTheme.theme.name'))->toBe('Commerce');
    expect($home->inertiaProps('publishedTheme.tokens.primary'))->toBe('#285747');
    expect($home->inertiaProps('content.sections.0.settings.title'))->toBe('Little things. Better days.');
    expect($home->inertiaProps('content.sections'))->toHaveCount(5);
    expect($home->inertiaProps('publishedTheme.menus.header'))->toHaveCount(7);
    $this->assertDatabaseHas('stores', ['id' => $store->id, 'status' => 'published', 'name' => 'Everyday & Co.']);
    expect($store->categories()->count())->toBe(4);
    expect($store->products()->count())->toBe(8);

    $product = $store->products()->where('slug', 'demo-stoneware-coffee-mug')->firstOrFail();
    Storage::disk('public')->assertExists($product->image_path);
    $this->get(route('shop.product', [$store->slug, $product->slug]))->assertOk();
    $this->get(route('shop.page', [$store->slug, 'our-story']))->assertOk();
    $asset = $home->inertiaProps('content.sections.0.settings.image_asset_id');
    $this->get(route('shop.theme.asset', [$store->slug, $asset, 'large']))->assertOk()->assertHeader('Content-Type', 'image/webp');

    $variant = $product->variants()->firstOrFail();
    [$cart, $quote, $data] = commerceQuote(['store' => $store, 'variant' => $variant, 'shipping' => $store->shippingMethods()->firstOrFail()]);
    expect($quote->snapshot['total_minor'])->toBe(2300);
    $order = app(CommerceService::class)->place($store, $cart, $data, null, 'demo-order-proof');
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'store_id' => $store->id, 'total_minor' => 2300]);
    expect($variant->fresh()->reserved)->toBe(1);
});

it('loads the selected theme design and catalog when the demo vendor activates another theme', function (string $slug, string $hero, string $category, string $product, string $color, string $brand, string $tagline) {
    $this->seed(DatabaseSeeder::class);
    $store = User::where('email', 'vendor@example.com')->firstOrFail()->store;
    $theme = Theme::whereHas('family', fn ($query) => $query->where('slug', $slug))->firstOrFail();
    $installation = app(ThemeDraftService::class)->install($store, $theme, $store->user_id);

    app(ThemePublicationService::class)->publish($store, $installation, 2, $installation->draftConfiguration->lock_version, fake()->uuid(), $store->user_id);

    $home = $this->get(route('shop.home', $store->slug))->assertOk();
    expect($home->inertiaProps('publishedTheme.theme.slug'))->toBe($slug);
    expect($home->inertiaProps('publishedTheme.tokens.primary'))->toBe($color);
    expect($home->inertiaProps('content.sections.0.settings.title'))->toBe($hero);
    expect($store->fresh()->name)->toBe($brand);
    expect($store->fresh()->settings['tagline'])->toBe($tagline);
    expect(collect($home->inertiaProps('content.sections'))->firstWhere('key', 'categories')['data']['categories'][0]['image_url'])->not->toBeNull();
    $this->assertDatabaseHas('categories', ['store_id' => $store->id, 'name' => $category, 'active' => true, 'sample_theme_id' => $theme->id]);
    $this->assertDatabaseHas('products', ['store_id' => $store->id, 'name' => $product, 'status' => 'published', 'sample_theme_id' => $theme->id]);
    expect($store->products()->where('status', 'published')->count())->toBe(6);
    $this->get(route('shop.product', [$store->slug, 'demo-stoneware-coffee-mug']))->assertNotFound();
    $this->get(route('shop.products', $store->slug))->assertOk();
})->with([
    'fashion' => ['fashion', 'The art of getting dressed.', 'Everyday Layers', 'Relaxed Cotton Shirt', '#4b3935', 'Form Studio', 'An everyday wardrobe, thoughtfully edited.'],
    'furniture' => ['furniture', 'Make yourself at home.', 'Living Room', 'Linen Two-Seat Sofa', '#635747', 'Hearth & Form', 'Comfortable spaces, considered pieces.'],
    'kids' => ['kids', 'Big ideas for little adventures.', 'Creative Play', 'Little Explorer Play Set', '#664d86', 'Little Wonder Shop', 'Room for curiosity, play, and imagination.'],
]);

it('restores commerce sample content when the demo vendor switches back and retains merchant products', function () {
    $this->seed(DatabaseSeeder::class);
    $store = User::where('email', 'vendor@example.com')->firstOrFail()->store;
    $merchantCategory = $store->categories()->create(['name' => 'My own collection', 'slug' => 'my-own-collection', 'active' => true]);
    $merchantProduct = $store->products()->create(['category_id' => $merchantCategory->id, 'name' => 'My own product', 'slug' => 'my-own-product', 'description' => 'A merchant-created product.', 'type' => 'physical', 'status' => 'published', 'featured' => false]);
    $fashion = Theme::whereHas('family', fn ($query) => $query->where('slug', 'fashion'))->firstOrFail();
    $fashionInstallation = app(ThemeDraftService::class)->install($store, $fashion, $store->user_id);
    app(ThemePublicationService::class)->publish($store, $fashionInstallation, 2, $fashionInstallation->draftConfiguration->lock_version, fake()->uuid(), $store->user_id);
    $commerce = Theme::whereHas('family', fn ($query) => $query->where('slug', 'commerce'))->firstOrFail();
    $commerceInstallation = $store->storeThemes()->where('theme_id', $commerce->id)->firstOrFail();

    app(ThemePublicationService::class)->publish($store, $commerceInstallation, 3, $commerceInstallation->draftConfiguration->lock_version, fake()->uuid(), $store->user_id);

    $home = $this->get(route('shop.home', $store->slug))->assertOk();
    expect($home->inertiaProps('publishedTheme.theme.slug'))->toBe('commerce');
    expect($home->inertiaProps('content.sections.0.settings.title'))->toBe('Little things. Better days.');
    expect($store->fresh()->settings['tagline'])->toBe('Thoughtful essentials for the everyday.');
    expect($store->products()->where('status', 'published')->count())->toBe(9);
    expect($merchantProduct->fresh()->status)->toBe('published');
    expect($merchantCategory->fresh()->active)->toBeTrue();
    $this->get(route('shop.product', [$store->slug, 'demo-stoneware-coffee-mug']))->assertOk();
    $this->get(route('shop.product', [$store->slug, 'demo-fashion-relaxed-cotton-shirt']))->assertNotFound();
});

it('updates an older installed theme draft to its own category navigation on activation', function () {
    $this->seed(DatabaseSeeder::class);
    $store = User::where('email', 'vendor@example.com')->firstOrFail()->store;
    $commerceCategory = $store->categories()->where('slug', 'kitchen-coffee')->firstOrFail();
    $store->categories()->where('sample_theme_id', $store->storefrontState->publishedConfiguration->installation->theme_id)->update(['sample_theme_id' => null]);
    $store->products()->whereNotNull('sample_theme_id')->update(['sample_theme_id' => null]);
    $furniture = Theme::whereHas('family', fn ($query) => $query->where('slug', 'furniture'))->firstOrFail();
    $installation = app(ThemeDraftService::class)->install($store, $furniture, $store->user_id);
    $homeDraft = $installation->draftConfiguration->pages()->where('slug', '__home__')->firstOrFail();
    $homeDraft->sections()->where('position', 0)->firstOrFail()->update(['settings' => ['layout' => 'split']]);
    $homeDraft->sections()->where('position', 4)->delete();
    $header = $installation->draftConfiguration->menus()->where('key', 'header')->firstOrFail();
    $header->items()->where('target_type', 'category')->delete();
    $header->items()->create(['store_id' => $store->id, 'configuration_id' => $installation->draft_configuration_id, 'label' => $commerceCategory->name, 'target_type' => 'category', 'target' => ['id' => $commerceCategory->id], 'position' => 4, 'enabled' => true]);

    $this->seed(VendorStorefrontSeeder::class);
    expect($homeDraft->sections()->count())->toBe(5);
    expect($homeDraft->sections()->where('position', 0)->firstOrFail()->settings['title'])->toBe('Make yourself at home.');

    app(ThemePublicationService::class)->publish($store, $installation, 2, $installation->draftConfiguration->lock_version, fake()->uuid(), $store->user_id);

    $home = $this->get(route('shop.home', $store->slug))->assertOk();
    expect($home->inertiaProps('content.sections.0.settings.title'))->toBe('Make yourself at home.');
    expect(collect($home->inertiaProps('content.sections'))->pluck('key')->all())->toContain('gallery');
    $labels = collect($home->inertiaProps('publishedTheme.menus.header'))->pluck('label');
    expect($labels->all())->toContain('Living Room');
    expect($labels->all())->not->toContain('Kitchen & Coffee');
    expect($commerceCategory->fresh()->active)->toBeFalse();
    expect($store->products()->where('status', 'published')->count())->toBe(6);
});

it('publishes every theme with populated sections and store-owned content', function (string $slug, string $type, string $hero, string $font) {
    $this->seed(ThemeSeeder::class);
    $owner = User::factory()->create();
    $store = app(ProvisionTenant::class)->handle($owner, 'Demo Shop', StoreType::where('slug', $type)->firstOrFail());
    $previous = $store->storefrontState->published_configuration_id;
    $theme = Theme::whereHas('family', fn ($query) => $query->where('slug', $slug))->firstOrFail();

    app(VendorStorefrontSeeder::class)->seedStore($store, $theme);

    $home = $this->get(route('shop.home', $store->slug))->assertOk();
    expect($home->inertiaProps('content.sections.0.settings.title'))->toBe($hero);
    expect($home->inertiaProps('publishedTheme.tokens.font'))->toBe($font);
    expect($home->inertiaProps('content.sections'))->toHaveCount(5);
    $state = $store->fresh()->storefrontState;
    expect($state->published_configuration_id)->not->toBe($previous);
    expect($state->publishedConfiguration->installation->theme_id)->toBe($theme->id);
    $this->assertDatabaseHas('theme_publications', ['store_id' => $store->id, 'previous_configuration_id' => $previous, 'configuration_id' => $state->published_configuration_id, 'action' => 'seed']);
    $this->assertDatabaseHas('storefront_states', ['store_id' => $store->id, 'generation' => 2]);
    expect($store->themeAssets()->count())->toBeGreaterThan(0);
    foreach ($state->publishedConfiguration->assets as $asset) {
        expect($asset->store_id)->toBe($store->id);
        Storage::disk('local')->assertExists($asset->original_path);
    }
    foreach ($store->products()->with('category', 'variants')->get() as $product) {
        expect($product->category->store_id)->toBe($store->id);
        expect($product->variants->first()->store_id)->toBe($store->id);
        expect($product->variants->first()->price_minor)->toBeGreaterThan(0);
        Storage::disk('public')->assertExists($product->image_path);
    }
})->with([
    'commerce' => ['commerce', 'general-store', 'Little things. Better days.', 'system'],
    'grocery' => ['grocery', 'grocery', 'A fresh start for your kitchen.', 'system'],
    'fashion' => ['fashion', 'fashion', 'The art of getting dressed.', 'serif'],
    'electronics' => ['electronics', 'electronics', 'Upgrade your everyday setup.', 'sans'],
    'furniture' => ['furniture', 'general-store', 'Make yourself at home.', 'serif'],
    'kids' => ['kids', 'general-store', 'Big ideas for little adventures.', 'sans'],
    'restaurant' => ['restaurant', 'restaurant', 'There is a place for you at our table.', 'serif'],
    'manti' => ['manti', 'restaurant', 'Small dumplings. Warm welcomes.', 'serif'],
]);

it('retains merchant changes and a subsequently activated theme when the demo seeder is rerun', function () {
    $this->seed(VendorStorefrontSeeder::class);
    $store = User::where('email', 'vendor@example.com')->firstOrFail()->store;
    $product = $store->products()->firstOrFail();
    $product->update(['name' => 'My edited product']);
    $variant = $product->variants()->firstOrFail();
    $variant->update(['on_hand' => 9, 'reserved' => 2, 'price_minor' => 4200]);
    $store->update(['name' => 'My shop', 'settings' => array_replace($store->settings, ['tagline' => 'My own words'])]);
    $fashion = Theme::whereHas('family', fn ($query) => $query->where('slug', 'fashion'))->firstOrFail();
    $installation = app(ThemeDraftService::class)->install($store->fresh(), $fashion, $store->user_id);
    app(ThemePublicationService::class)->publish($store, $installation, 2, $installation->draftConfiguration->lock_version, fake()->uuid(), $store->user_id);
    $publishedId = $store->fresh()->storefrontState->published_configuration_id;
    $assetCount = $store->themeAssets()->count();
    $configurationCount = $store->themeConfigurations()->count();

    $this->seed(VendorStorefrontSeeder::class);

    expect($store->fresh()->storefrontState->published_configuration_id)->toBe($publishedId);
    expect($store->fresh()->name)->toBe('My shop');
    expect($store->fresh()->settings['tagline'])->toBe('My own words');
    expect($store->products()->count())->toBe(14);
    expect($store->products()->where('status', 'published')->count())->toBe(6);
    expect($product->fresh()->name)->toBe('My edited product');
    expect($variant->fresh()->only(['on_hand', 'reserved', 'price_minor']))->toBe(['on_hand' => 9, 'reserved' => 2, 'price_minor' => 4200]);
    expect($store->themeAssets()->count())->toBe($assetCount);
    expect($store->themeConfigurations()->count())->toBe($configurationCount);
});

it('does not expose another stores products or private theme media', function () {
    $other = commerceFixture();
    $otherProductId = $other['product']->id;
    $otherImage = $other['store']->storefrontState->publishedConfiguration->assets->firstOrFail();
    $this->seed(VendorStorefrontSeeder::class);
    $store = User::where('email', 'vendor@example.com')->firstOrFail()->store;

    $home = $this->get(route('shop.home', $store->slug))->assertOk();

    $products = collect($home->inertiaProps('content.sections'))->flatMap(fn ($section) => $section['data']['products'] ?? []);
    expect($products->pluck('id')->all())->not->toContain($otherProductId);
    expect($products->pluck('store_id')->unique()->all())->toBe([$store->id]);
    $this->get(route('shop.theme.asset', [$store->slug, $otherImage->id, 'large']))->assertNotFound();
    expect($other['store']->products()->count())->toBe(1);
});

it('does not create demo storefront content in production', function () {
    $environment = app()->environment();
    app()->instance('env', 'production');
    try {
        $this->seed(VendorStorefrontSeeder::class);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('products', 0);
    } finally {
        app()->instance('env', $environment);
    }
});
