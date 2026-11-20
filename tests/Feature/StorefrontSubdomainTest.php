<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreType;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

it('opens draft store homepages on their own subdomains without exposing a private catalog', function () {
    $restaurant = StoreType::where('slug', 'restaurant')->firstOrFail();
    $a = Store::factory()->create(['slug' => 'restaurant-one', 'name' => 'First Restaurant', 'store_type_id' => $restaurant->id, 'settings' => ['tagline' => 'Fresh from our kitchen', 'accent' => '#612a1d', 'address' => '12 Market Street', 'phone' => '+1 234 567', 'support_email' => 'hello@example.test', 'payment_instructions' => 'Private payment details']]);
    $b = Store::factory()->create(['slug' => 'restaurant-two', 'name' => 'Second Restaurant', 'store_type_id' => $restaurant->id]);
    Product::factory()->create(['store_id' => $a->id, 'name' => 'Private menu item', 'status' => 'published']);

    $this->get($a->storefront_url)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Storefront/ComingSoon')->where('store.name', 'First Restaurant')->where('store.store_type.slug', 'restaurant')->where('store.settings.tagline', 'Fresh from our kitchen')->where('store.settings.accent', '#612a1d')->where('store.settings.address', '12 Market Street')->missing('products')->missing('store.user_id')->missing('store.tenant')->missing('store.settings.payment_instructions'));
    $this->get($b->storefront_url)->assertInertia(fn (Assert $page) => $page->where('store.name', 'Second Restaurant'));
    expect($a->fresh()->status)->toBe('draft');
    $this->head($a->storefront_url)->assertOk();
});

it('keeps draft catalog account and checkout endpoints private', function () {
    $store = Store::factory()->create(['slug' => 'private-draft']);
    $product = Product::factory()->create(['store_id' => $store->id]);
    $this->get(route('shop.products', $store))->assertNotFound();
    $this->get(route('shop.product', [$store, $product->slug]))->assertNotFound();
    $this->get(route('shop.checkout', $store))->assertNotFound();
    $this->get(route('customer.login', $store))->assertNotFound();
    $this->post(route('shop.cart.store', $store), ['product_variant_id' => 1, 'quantity' => 1])->assertNotFound();
    $this->post(route('shop.place', $store), [])->assertNotFound();
    $this->assertDatabaseCount('carts', 0);
    $this->assertDatabaseCount('orders', 0);
});

it('shows draft branding even when catalog capabilities have not been enabled', function () {
    $type = StoreType::factory()->create(['features' => ['catalog' => false]]);
    $store = Store::factory()->create(['store_type_id' => $type->id, 'slug' => 'prelaunch-without-catalog']);
    $this->get($store->storefront_url)->assertInertia(fn (Assert $page) => $page->component('Storefront/ComingSoon'));
});

it('serves published restaurant menus categories products and branding from the resolved store', function () {
    $a = commerceFixture();
    $b = commerceFixture();
    $a['store']->update(['store_type_id' => StoreType::where('slug', 'restaurant')->value('id'), 'name' => 'Market Kitchen', 'settings' => array_merge($a['store']->settings, ['tagline' => 'Lunch made fresh', 'accent' => '#77332c'])]);
    $category = Category::create(['store_id' => $a['store']->id, 'name' => 'Lunch menu', 'slug' => 'lunch', 'active' => true]);
    $a['product']->update(['name' => 'Kitchen Special', 'category_id' => $category->id]);
    $a['product']->categories()->sync([$category->id]);
    Product::factory()->create(['store_id' => $a['store']->id, 'name' => 'Unreleased dish', 'status' => 'draft']);

    $this->get($a['store']->storefront_url)->assertInertia(fn (Assert $page) => $page->component('Storefront/ThemePage')->where('store.name', 'Market Kitchen')->where('store.store_type.slug', 'restaurant')->where('store.settings.accent', '#77332c'));
    $this->get(route('shop.products', $a['store']))->assertInertia(fn (Assert $page) => $page->has('categories', 1)->where('categories.0.name', 'Lunch menu')->has('products.data', 1)->where('products.data.0.name', 'Kitchen Special')->where('products.data.0.variants.0.price_minor', 1000));
    $this->get(route('shop.products', ['store' => $a['store']->slug, 'category' => $category->id, 'search' => 'Kitchen']))->assertInertia(fn (Assert $page) => $page->has('products.data', 1));
    $this->get(route('shop.products', $b['store']))->assertInertia(fn (Assert $page) => $page->where('products.data.0.id', $b['product']->id));
    $this->get(route('shop.product', [$b['store'], 'kitchen-special']))->assertNotFound();
});

it('never exposes a prelaunch page for closed stores or suspended tenants', function (string $status) {
    $store = Store::factory()->create(['status' => $status, 'slug' => 'unavailable-store']);
    $this->get($store->storefront_url)->assertNotFound();
})->with(['suspended', 'archived', 'maintenance']);

it('rejects draft homepages for suspended organizations and unknown subdomains', function () {
    $store = Store::factory()->create(['slug' => 'organization-suspended']);
    $store->tenant->update(['status' => 'suspended']);
    $this->get($store->storefront_url)->assertNotFound();
    $this->get(str_replace($store->slug, 'unknown-restaurant', $store->storefront_url))->assertNotFound();
    $this->get($store->storefront_url.'/admin/dashboard')->assertNotFound();
    $this->get(route('admin.login'))->assertOk();
    $this->get(route('login'))->assertOk();
});
