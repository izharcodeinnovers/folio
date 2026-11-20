<?php

use App\Models\Cart;
use App\Models\Product;
use App\Models\SectionTemplate;
use App\Services\CommerceService;
use App\Services\SectionDataResolver;
use Database\Seeders\ThemeSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

it('creates a simple product without variants and sells its own stock', function () {
    $fixture = commerceFixture();
    $payload = [
        'name' => 'Canvas bag', 'slug' => 'canvas-bag', 'type' => 'simple', 'status' => 'published',
        'sku' => 'BAG-1', 'price_minor' => 2500, 'weight_grams' => 500, 'initial_stock' => 5, 'reorder_point' => 2,
    ];

    $this->actingAs($fixture['user'])->post(route('vendor.products.store', $fixture['store']), $payload)->assertSessionHasNoErrors();
    $product = Product::where('slug', 'canvas-bag')->firstOrFail();
    expect($product->variants()->count())->toBe(0);
    expect($product->on_hand)->toBe(5);
    $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'quantity' => 5, 'reason' => 'Opening stock']);

    $this->post(route('shop.cart.store', $fixture['store']), ['product_id' => $product->id, 'quantity' => 2])->assertSessionHasNoErrors();
    $cart = Cart::where('store_id', $fixture['store']->id)->latest('id')->firstOrFail();
    $this->assertDatabaseHas('cart_lines', ['cart_id' => $cart->id, 'product_id' => $product->id, 'product_variant_id' => null, 'quantity' => 2]);
    $this->get(route('shop.cart', $fixture['store']))->assertInertia(fn (Assert $page) => $page->where('cart.lines.0.product.name', 'Canvas bag'));

    $service = app(CommerceService::class);
    $quote = $service->quote($fixture['store'], $cart, ['country' => 'US', 'shipping_method_id' => $fixture['shipping']->id]);
    expect($quote->snapshot['subtotal_minor'])->toBe(5000);
    $order = $service->place($fixture['store'], $cart, [
        'quote_token' => $quote->token, 'idempotency_key' => fake()->uuid(), 'name' => 'A Customer',
        'email' => 'buyer@example.test', 'payment_method' => 'cod',
        'address' => ['line1' => '1 Example Road', 'city' => 'City', 'postal_code' => '10000', 'country' => 'US'],
    ], null, 'simple-proof');
    expect($product->fresh()->reserved)->toBe(2);
    $orderLine = $order->lines()->firstOrFail();
    expect($orderLine->product_variant_id)->toBeNull();
    $service->ship($order, ['carrier' => 'Courier', 'tracking_number' => 'BAG-TRACK', 'lines' => [['id' => $orderLine->id, 'quantity' => 2]]]);
    expect($product->fresh()->on_hand)->toBe(3);
    expect($product->fresh()->reserved)->toBe(0);
    $this->get(route('vendor.inventory', $fixture['store']))
        ->assertInertia(fn (Assert $page) => $page->where('simpleProducts.data.0.id', $product->id));
    $this->post(route('vendor.inventory.products.adjust', [$fixture['store'], $product]), ['quantity' => -1, 'reason' => 'Damaged item'])
        ->assertSessionHasNoErrors();
    expect($product->fresh()->on_hand)->toBe(2);

    unset($payload['initial_stock']);
    $payload['price_minor'] = 2700;
    $this->post(route('vendor.products.update', [$fixture['store'], $product]), $payload)->assertSessionHasNoErrors();
    expect($product->fresh()->price_minor)->toBe(2700);
    expect($product->fresh()->on_hand)->toBe(2);
});

it('creates configurable variants and requires at least one', function () {
    $fixture = commerceFixture();
    $payload = [
        'name' => 'Linen shirt', 'slug' => 'linen-shirt', 'type' => 'configurable', 'status' => 'draft',
        'variants' => [
            ['name' => 'Small', 'sku' => 'LINEN-S', 'price_minor' => 3000, 'weight_grams' => 400, 'initial_stock' => 2, 'reorder_point' => 1],
            ['name' => 'Large', 'sku' => 'LINEN-L', 'price_minor' => 3200, 'weight_grams' => 450, 'initial_stock' => 3, 'reorder_point' => 1, 'active' => false],
        ],
    ];

    $this->actingAs($fixture['user'])->post(route('vendor.products.store', $fixture['store']), $payload)->assertSessionHasNoErrors();
    $product = Product::where('slug', 'linen-shirt')->firstOrFail();
    expect($product->variants()->count())->toBe(2);
    expect($product->price_minor)->toBeNull();
    expect($product->variants()->where('sku', 'LINEN-L')->firstOrFail()->active)->toBeFalse();
    $cart = Cart::create(['store_id' => $fixture['store']->id, 'token_hash' => hash('sha256', fake()->uuid()), 'expires_at' => now()->addDay()]);
    $cart->lines()->create(['product_variant_id' => $product->variants()->where('sku', 'LINEN-S')->value('id'), 'quantity' => 1]);
    $product->update(['status' => 'published']);
    $quote = app(CommerceService::class)->quote($fixture['store'], $cart, ['country' => 'US', 'shipping_method_id' => $fixture['shipping']->id]);
    expect($quote->snapshot['physical_quantity'])->toBe(1);

    $payload['slug'] = 'shirt-without-variants';
    $payload['variants'] = [];
    $this->post(route('vendor.products.store', $fixture['store']), $payload)->assertSessionHasErrors('variants');
});

it('requires a private file to activate a downloadable product without variants', function () {
    Storage::fake('local');
    $fixture = commerceFixture();
    $payload = ['name' => 'Style guide', 'slug' => 'style-guide', 'type' => 'downloadable', 'status' => 'published', 'sku' => 'GUIDE-1', 'price_minor' => 900];

    $this->actingAs($fixture['user'])->post(route('vendor.products.store', $fixture['store']), $payload)->assertSessionHasErrors('digital_file');
    $payload['digital_file'] = UploadedFile::fake()->createWithContent('guide.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
    $this->post(route('vendor.products.store', $fixture['store']), $payload)->assertSessionHasNoErrors();
    $product = Product::where('slug', 'style-guide')->firstOrFail();
    expect($product->variants()->count())->toBe(0);
    Storage::disk('local')->assertExists($product->digital_path);

    $this->post(route('shop.cart.store', $fixture['store']), ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasNoErrors();
    $cart = Cart::where('store_id', $fixture['store']->id)->latest('id')->firstOrFail();
    $quote = app(CommerceService::class)->quote($fixture['store'], $cart, ['country' => 'US']);
    expect($quote->snapshot['shipping_minor'])->toBe(0);
    expect($quote->snapshot['lines'][0]['type'])->toBe('downloadable');
    $service = app(CommerceService::class);
    $order = $service->place($fixture['store'], $cart, [
        'quote_token' => $quote->token, 'idempotency_key' => fake()->uuid(), 'name' => 'A Customer',
        'email' => 'buyer@example.test', 'payment_method' => 'offline',
        'address' => ['line1' => '1 Example Road', 'city' => 'City', 'postal_code' => '10000', 'country' => 'US'],
    ], null, 'download-proof');
    $line = $order->lines()->firstOrFail();
    expect($line->product_id)->toBe($product->id);
    expect($line->product_variant_id)->toBeNull();
    $service->settle($order, 'BANK-DOWNLOAD');
    expect($order->fresh()->fulfillment_status)->toBe('fulfilled');
    $this->withSession(['order_'.$order->id => 'download-proof'])
        ->get(route('shop.download', [$fixture['store']->slug, $order->number, $line]))->assertDownload();
    $return = $service->requestReturn($order, ['reason' => 'Wrong guide', 'lines' => [['id' => $line->id, 'quantity' => 1]]]);
    $service->resolveReturn($return, ['status' => 'approved', 'resolution' => 'Approved', 'restock' => false], null);
    $service->resolveReturn($return, ['status' => 'received', 'resolution' => 'Received', 'restock' => false], null);
    expect(fn () => $service->resolveReturn($return, ['status' => 'resolved', 'resolution' => 'Done', 'restock' => true], null))
        ->toThrow(ValidationException::class, 'Virtual and downloadable products have no stock to restore.');
    $service->resolveReturn($return, ['status' => 'resolved', 'resolution' => 'Done', 'restock' => false], null);
    expect($line->fresh()->returned_quantity)->toBe(1);
});

it('rejects variants on simple products and incomplete type changes on edit', function () {
    $fixture = commerceFixture();
    $payload = [
        'name' => 'Plain shirt', 'slug' => 'plain-shirt', 'type' => 'simple', 'status' => 'draft',
        'sku' => 'PLAIN-1', 'price_minor' => 1000,
        'variants' => [['name' => 'Default', 'sku' => 'BAD-1', 'price_minor' => 1000, 'reorder_point' => 1]],
    ];
    $this->actingAs($fixture['user'])->post(route('vendor.products.store', $fixture['store']), $payload)->assertSessionHasErrors('variants');
    $this->assertDatabaseMissing('products', ['slug' => 'plain-shirt']);

    unset($payload['variants']);
    $this->post(route('vendor.products.store', $fixture['store']), $payload)->assertSessionHasNoErrors();
    $product = Product::where('slug', 'plain-shirt')->firstOrFail();
    $payload['type'] = 'configurable';
    $this->post(route('vendor.products.update', [$fixture['store'], $product]), $payload)->assertSessionHasErrors(['sku', 'price_minor', 'variants']);
    expect($product->fresh()->type)->toBe('simple');
});

it('creates a virtual product without stock, shipping, or variants', function () {
    $fixture = commerceFixture();
    $this->actingAs($fixture['user'])->post(route('vendor.products.store', $fixture['store']), [
        'name' => 'Styling consultation', 'slug' => 'styling-consultation', 'type' => 'virtual',
        'status' => 'published', 'sku' => 'STYLING-1', 'price_minor' => 5000,
    ])->assertSessionHasNoErrors();
    $product = Product::where('slug', 'styling-consultation')->firstOrFail();
    expect($product->variants()->count())->toBe(0);

    $this->post(route('shop.cart.store', $fixture['store']), ['product_id' => $product->id, 'quantity' => 1])->assertSessionHasNoErrors();
    $cart = Cart::where('store_id', $fixture['store']->id)->latest('id')->firstOrFail();
    $quote = app(CommerceService::class)->quote($fixture['store'], $cart, ['country' => 'US']);
    expect($quote->snapshot['subtotal_minor'])->toBe(5000);
    expect($quote->snapshot['physical_quantity'])->toBe(0);
    expect($quote->snapshot['shipping_minor'])->toBe(0);
    $order = app(CommerceService::class)->place($fixture['store'], $cart, [
        'quote_token' => $quote->token, 'idempotency_key' => fake()->uuid(), 'name' => 'A Customer',
        'email' => 'buyer@example.test', 'payment_method' => 'offline',
        'address' => ['line1' => '1 Example Road', 'city' => 'City', 'postal_code' => '10000', 'country' => 'US'],
    ], null, 'virtual-proof');
    expect($order->lines()->firstOrFail()->product_id)->toBe($product->id);
    app(CommerceService::class)->settle($order, 'BANK-VIRTUAL');
    expect($order->fresh()->status)->toBe('completed');
});

it('does not let another store add a direct product to its cart', function () {
    $owner = commerceFixture();
    $other = commerceFixture();
    $product = Product::create([
        'store_id' => $owner['store']->id, 'name' => 'Private bag', 'slug' => 'private-bag',
        'type' => 'simple', 'status' => 'published', 'sku' => 'PRIVATE-BAG', 'price_minor' => 1000, 'on_hand' => 2,
    ]);

    $this->post(route('shop.cart.store', $other['store']), ['product_id' => $product->id, 'quantity' => 1])->assertNotFound();
    $this->assertDatabaseMissing('cart_lines', ['product_id' => $product->id]);
});

it('keeps variants inside one storefront product and respects each visibility toggle', function () {
    $fixture = commerceFixture();
    $product = $fixture['product'];
    $variant = $fixture['variant'];
    $data = [
        'name' => $product->name, 'slug' => $product->slug, 'type' => 'configurable', 'status' => 'published',
        'variants' => [
            ['id' => $variant->id, 'name' => 'Small', 'sku' => $variant->sku, 'price_minor' => 1000, 'weight_grams' => 500, 'reorder_point' => 5, 'active' => true],
            ['name' => 'Large', 'sku' => 'TEST-LARGE', 'price_minor' => 1200, 'weight_grams' => 600, 'reorder_point' => 5, 'active' => false],
        ],
    ];

    $this->actingAs($fixture['user'])->post(route('vendor.products.update', [$fixture['store'], $product]), $data)->assertSessionHasNoErrors();
    expect($product->fresh()->type)->toBe('configurable');
    $inactive = $product->variants()->where('sku', 'TEST-LARGE')->firstOrFail();
    expect($inactive->active)->toBeFalse();
    $data['variants'][1]['id'] = $inactive->id;
    $this->get(route('vendor.products.edit', [$fixture['store'], $product]))
        ->assertInertia(fn (Assert $page) => $page->has('product.variants', 2));
    $this->get(route('shop.products', $fixture['store']))
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->has('products.data.0.variants', 1));
    $this->post(route('shop.cart.store', $fixture['store']), ['product_variant_id' => $inactive->id, 'quantity' => 1])->assertNotFound();

    $data['variants'][0]['active'] = false;
    $this->post(route('vendor.products.update', [$fixture['store'], $product]), $data)->assertSessionHasNoErrors();
    $this->get(route('shop.products', $fixture['store']))->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
    $this->get(route('shop.product', [$fixture['store']->slug, $product->slug]))->assertNotFound();

    $data['variants'][1]['active'] = true;
    $this->post(route('vendor.products.update', [$fixture['store'], $product]), $data)->assertSessionHasNoErrors();
    $this->get(route('shop.products', $fixture['store']))
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->has('products.data.0.variants', 1));
});

it('moves stock safely when changing a variant product to simple and back', function () {
    $fixture = commerceFixture();
    $product = $fixture['product'];
    $variant = $fixture['variant'];
    $data = [
        'name' => $product->name, 'slug' => $product->slug, 'type' => 'simple', 'status' => 'published',
        'sku' => $variant->sku, 'price_minor' => $variant->price_minor, 'weight_grams' => $variant->weight_grams,
        'reorder_point' => 5,
    ];

    $this->actingAs($fixture['user'])->post(route('vendor.products.update', [$fixture['store'], $product]), $data)->assertSessionHasNoErrors();
    expect($product->fresh()->type)->toBe('simple');
    expect($product->fresh()->on_hand)->toBe(5);
    expect($variant->fresh()->on_hand)->toBe(0);
    expect($variant->fresh()->active)->toBeFalse();
    $this->get(route('shop.product', [$fixture['store']->slug, $product->slug]))->assertOk();

    $data['type'] = 'configurable';
    unset($data['sku'], $data['price_minor'], $data['weight_grams'], $data['reorder_point']);
    $data['variants'] = [['id' => $variant->id, 'name' => 'Default', 'sku' => $variant->sku, 'price_minor' => 1000, 'weight_grams' => 500, 'initial_stock' => 5, 'reorder_point' => 5, 'active' => true]];
    $this->post(route('vendor.products.update', [$fixture['store'], $product]), $data)->assertSessionHasNoErrors();
    expect($product->fresh()->type)->toBe('configurable');
    expect($product->fresh()->on_hand)->toBe(0);
    expect($variant->fresh()->on_hand)->toBe(5);
    expect($variant->fresh()->active)->toBeTrue();
});

it('blocks a type change while variant stock is reserved for an order', function () {
    $fixture = commerceFixture();
    $fixture['variant']->update(['reserved' => 1]);

    $this->actingAs($fixture['user'])->post(route('vendor.products.update', [$fixture['store'], $fixture['product']]), [
        'name' => $fixture['product']->name, 'slug' => $fixture['product']->slug, 'type' => 'simple',
        'status' => 'published', 'sku' => $fixture['variant']->sku, 'price_minor' => 1000,
    ])->assertSessionHasErrors('type');

    expect($fixture['product']->fresh()->type)->toBe('physical');
    expect($fixture['variant']->fresh()->on_hand)->toBe(5);
});

it('requires all simple stock to be allocated when converting to configurable', function () {
    $fixture = commerceFixture();
    $product = Product::create([
        'store_id' => $fixture['store']->id, 'name' => 'Direct item', 'slug' => 'direct-item',
        'type' => 'simple', 'status' => 'published', 'sku' => 'DIRECT-ITEM', 'price_minor' => 1000,
        'on_hand' => 5,
    ]);

    $this->actingAs($fixture['user'])->post(route('vendor.products.update', [$fixture['store'], $product]), [
        'name' => $product->name, 'slug' => $product->slug, 'type' => 'configurable', 'status' => 'published',
        'variants' => [['name' => 'Only option', 'sku' => 'DIRECT-OPTION', 'price_minor' => 1000, 'initial_stock' => 2, 'reorder_point' => 5, 'active' => true]],
    ])->assertSessionHasErrors('variants');

    expect($product->fresh()->type)->toBe('simple');
    expect($product->fresh()->on_hand)->toBe(5);
    expect($product->variants()->count())->toBe(0);
});

it('ranks paid simple product sales in a bestseller section', function () {
    $this->seed(ThemeSeeder::class);
    $fixture = commerceFixture();
    $product = Product::create([
        'store_id' => $fixture['store']->id, 'name' => 'Bestselling bag', 'slug' => 'bestselling-bag',
        'type' => 'simple', 'status' => 'published', 'sku' => 'BEST-BAG', 'price_minor' => 1000, 'weight_grams' => 300, 'on_hand' => 3,
    ]);
    $cart = Cart::create(['store_id' => $fixture['store']->id, 'token_hash' => hash('sha256', fake()->uuid()), 'expires_at' => now()->addDay()]);
    $cart->lines()->create(['product_id' => $product->id, 'quantity' => 1]);
    $service = app(CommerceService::class);
    $quote = $service->quote($fixture['store'], $cart, ['country' => 'US', 'shipping_method_id' => $fixture['shipping']->id]);
    $order = $service->place($fixture['store'], $cart, [
        'quote_token' => $quote->token, 'idempotency_key' => fake()->uuid(), 'name' => 'A Customer',
        'email' => 'buyer@example.test', 'payment_method' => 'offline',
        'address' => ['line1' => '1 Example Road', 'city' => 'City', 'postal_code' => '10000', 'country' => 'US'],
    ], null, 'best-proof');
    $service->settle($order, 'BANK-BEST');

    $configuration = $fixture['store']->storefrontState->publishedConfiguration;
    $page = $configuration->pages()->where('slug', '__home__')->firstOrFail();
    $template = SectionTemplate::where('key', 'bestsellers')->firstOrFail();
    $hidden = Product::create([
        'store_id' => $fixture['store']->id, 'name' => 'Hidden configurable', 'slug' => 'hidden-configurable',
        'type' => 'configurable', 'status' => 'published',
    ]);
    $hidden->variants()->create([
        'store_id' => $fixture['store']->id, 'name' => 'Default', 'sku' => 'HIDDEN-CONFIG',
        'price_minor' => 1000, 'weight_grams' => 100, 'on_hand' => 1, 'active' => false,
    ]);
    $page->sections()->create([
        'store_id' => $fixture['store']->id, 'configuration_id' => $configuration->id,
        'section_template_id' => $template->id, 'stable_key' => (string) Str::uuid(), 'position' => 999,
        'enabled' => true, 'settings' => ['limit' => 8], 'source' => [], 'responsive' => [],
    ]);
    $configuration->load('pages.sections.template');
    $resolved = app(SectionDataResolver::class)->page($fixture['store'], $configuration, '__home__');
    $section = collect($resolved['sections'])->firstWhere('key', 'bestsellers');
    expect($section['data']['products']->first()->id)->toBe($product->id);
    expect($section['data']['products']->pluck('id'))->not->toContain($hidden->id);
});

it('requires a matching variant and prices each selection separately', function (string $type) {
    $fixture = commerceFixture();
    $product = $fixture['product'];
    $product->update(['type' => $type, 'digital_path' => $type === 'digital' ? 'guide.pdf' : null]);
    $first = $fixture['variant'];
    $second = $first->replicate();
    $second->fill(['sku' => 'ANOTHER-SKU', 'price_minor' => 2300])->save();
    $url = route('shop.cart.store', $fixture['store']);
    $data = ['product_id' => $product->id, 'quantity' => 1];

    $this->post($url, $data)->assertSessionHasErrors('product_variant_id');
    $other = Product::factory()->create(['store_id' => $product->store_id, 'type' => 'simple']);
    $this->post($url, ['product_id' => $other->id, 'product_variant_id' => $first->id, 'quantity' => 1])->assertNotFound();
    $this->assertDatabaseCount('cart_lines', 0);
    foreach ([$first, $first, $second] as $variant) {
        $this->post($url, $data + ['product_variant_id' => $variant->id])->assertSessionHasNoErrors();
    }
    $cart = Cart::where('store_id', $product->store_id)->firstOrFail();
    expect($cart->lines()->count())->toBe(2);
    $line = $cart->lines()->where('product_variant_id', $first->id)->firstOrFail();
    expect($line->quantity)->toBe(2);
    $this->post($url, ['quantity' => 4, 'product_variant_id' => $first->id] + $data)->assertSessionHasErrors('quantity');
    expect($line->fresh()->quantity)->toBe(2);
    $this->patch(route('shop.cart.update', [$fixture['store'], $line]), ['quantity' => 3, 'product_variant_id' => $first->id] + $data)->assertSessionHasNoErrors();
    $quote = app(CommerceService::class)->quote($fixture['store'], $cart, ['country' => 'US', 'shipping_method_id' => $fixture['shipping']->id]);
    expect($quote->snapshot['subtotal_minor'])->toBe(5300);
})->with(['configurable', 'physical', 'digital']);

it('rejects a downloadable cart item without a configured file', function () {
    $fixture = commerceFixture();
    $fixture['product']->update(['type' => 'downloadable', 'digital_path' => null]);
    $this->post(route('shop.cart.store', $fixture['store']), ['product_id' => $fixture['product']->id, 'quantity' => 1])->assertSessionHasErrors('product_id');
    $this->assertDatabaseCount('cart_lines', 0);
});
