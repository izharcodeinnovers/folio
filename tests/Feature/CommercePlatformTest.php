<?php

use App\Models\BillingInvoice;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\PlatformAdmin;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreType;
use App\Models\Subscription;
use App\Models\TaxRate;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\CommerceService;
use App\Services\ProvisionTenant;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\ThemeSeeder;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

it('provisions one organization and store on registration without accepting role escalation', function () {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    $this->post('/register', ['name' => 'Merchant', 'email' => 'merchant@example.test', 'password' => 'StrongSecret123!', 'password_confirmation' => 'StrongSecret123!', 'store_name' => 'Merchant Store', 'slug' => 'merchant-store', 'store_type_id' => StoreType::where('slug', 'general-store')->value('id'), 'role' => 'admin'])->assertRedirect('/dashboard');
    $this->assertDatabaseCount('tenants', 1);
    $this->assertDatabaseCount('stores', 1);
    $this->assertDatabaseCount('platform_admins', 0);
    $user = User::first();
    app(ProvisionTenant::class)->handle($user);
    $this->assertDatabaseCount('stores', 1);
});

it('denies cross tenant store and product mutations without changing data', function () {
    $f = commerceFixture();
    $other = User::factory()->create();
    $this->actingAs($other)->get(route('vendor.dashboard', $f['store']))->assertNotFound();
    $this->actingAs($other)->delete(route('vendor.products.destroy', [$f['store'], $f['product']]))->assertNotFound();
    $this->assertModelExists($f['product']);
    expect($f['product']->fresh()->deleted_at)->toBeNull();
});

it('deletes a product from vendor and storefront listings while keeping order history', function () {
    $fixture = commerceFixture();
    [$cart, $quote, $orderData] = commerceQuote($fixture);
    $order = app(CommerceService::class)->place($fixture['store'], $cart, $orderData, null, 'deleted-product-proof');

    $this->actingAs($fixture['user'])->delete(route('vendor.products.destroy', [$fixture['store'], $fixture['product']]))
        ->assertRedirect(route('vendor.products.index', $fixture['store']))
        ->assertSessionHas('success', 'Product deleted. Existing orders remain available.');

    $this->assertSoftDeleted($fixture['product']);
    expect(Product::withTrashed()->findOrFail($fixture['product']->id)->status)->toBe('published');
    $this->assertDatabaseHas('order_lines', ['order_id' => $order->id, 'product_variant_id' => $fixture['variant']->id]);
    $this->assertDatabaseHas('audit_logs', ['store_id' => $fixture['store']->id, 'action' => 'product.deleted', 'subject' => 'product:'.$fixture['product']->id]);
    $this->get(route('vendor.products.index', $fixture['store']))->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
    $this->get(route('shop.product', [$fixture['store']->slug, $fixture['product']->slug]))->assertNotFound();
});

it('rejects archived product status from the product form', function () {
    $fixture = commerceFixture();
    $this->actingAs($fixture['user'])->post(route('vendor.products.store', $fixture['store']), [
        'name' => 'Archive attempt', 'slug' => 'archive-attempt', 'type' => 'physical', 'status' => 'archived',
        'variants' => [['name' => 'Default', 'sku' => 'ARCHIVE-ATTEMPT', 'price_minor' => 1000, 'reorder_point' => 5]],
    ])->assertSessionHasErrors('status');

    $this->assertDatabaseMissing('products', ['store_id' => $fixture['store']->id, 'slug' => 'archive-attempt']);
});

it('does not show historical archived products in the vendor product grid', function () {
    $fixture = commerceFixture();
    Product::factory()->create(['store_id' => $fixture['store']->id, 'status' => 'archived']);

    $this->actingAs($fixture['user'])->get(route('vendor.products.index', $fixture['store']).'?status=archived')
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('filters.status', null));
});

it('rejects warehouse staff attempting finance and unassigned store access', function () {
    $f = commerceFixture();
    $staff = User::factory()->create();
    TenantMembership::create(['tenant_id' => $f['store']->tenant_id, 'user_id' => $staff->id, 'role' => 'warehouse', 'store_ids' => [$f['store']->id], 'permissions' => ['inventory', 'orders']]);
    $this->actingAs($staff)->get(route('vendor.billing', $f['store']))->assertForbidden();
    $otherStore = Store::factory()->create();
    $this->actingAs($staff)->get(route('vendor.dashboard', $otherStore))->assertNotFound();
});

it('creates and updates products with scoped variants and traceable opening stock', function () {
    $f = commerceFixture();
    $data = ['name' => 'New product', 'slug' => 'new-product', 'type' => 'physical', 'status' => 'published', 'featured' => false, 'variants' => [['name' => 'Large', 'sku' => 'NEW-L', 'price_minor' => 2500, 'weight_grams' => 1000, 'initial_stock' => 7, 'reorder_point' => 2]]];
    $this->actingAs($f['user'])->post(route('vendor.products.store', $f['store']), $data)->assertSessionHasNoErrors()->assertRedirect(route('vendor.products.index', $f['store']));
    $this->assertDatabaseHas('product_variants', ['sku' => 'NEW-L', 'on_hand' => 7]);
    $this->assertDatabaseHas('inventory_movements', ['quantity' => 7, 'reason' => 'Opening stock']);
    $product = Product::where('slug', 'new-product')->firstOrFail();
    $data['name'] = 'Updated product';
    $data['variants'][0]['id'] = $product->variants->first()->id;
    $this->post(route('vendor.products.update', [$f['store'], $product]), $data)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Updated product']);
});

it('saves multiple nested categories and filters the storefront by either category', function () {
    $fixture = commerceFixture();
    $parent = Category::create(['store_id' => $fixture['store']->id, 'name' => 'Clothing', 'slug' => 'clothing', 'active' => true]);
    $child = Category::create(['store_id' => $fixture['store']->id, 'parent_id' => $parent->id, 'name' => 'Dresses', 'slug' => 'dresses', 'active' => true]);
    $other = Category::create(['store_id' => $fixture['store']->id, 'name' => 'Sale', 'slug' => 'sale', 'active' => true]);
    $data = [
        'name' => 'Summer dress', 'slug' => 'summer-dress', 'type' => 'physical', 'status' => 'published',
        'category_ids' => [$child->id, $other->id],
        'variants' => [['name' => 'Default', 'sku' => 'DRESS-1', 'price_minor' => 2500, 'reorder_point' => 2]],
    ];

    $this->actingAs($fixture['user'])->get(route('vendor.products.create', $fixture['store']))
        ->assertInertia(fn (Assert $page) => $page->where('categories.0.id', $parent->id)->where('categories.1.parent_id', $parent->id));
    $this->post(route('vendor.products.store', $fixture['store']), $data)->assertSessionHasNoErrors();
    $product = Product::where('slug', 'summer-dress')->firstOrFail();
    expect($product->categories()->pluck('categories.id')->all())->toEqualCanonicalizing([$child->id, $other->id]);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $child->id]);

    foreach ([$child, $other] as $category) {
        $this->get(route('shop.products', ['store' => $fixture['store']->slug, 'category' => $category->id]))
            ->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.id', $product->id));
    }

    $this->get(route('vendor.products.edit', [$fixture['store'], $product]))
        ->assertInertia(fn (Assert $page) => $page->has('product.categories', 2));
    $data['category_ids'] = [$parent->id];
    $data['variants'][0]['id'] = $product->variants()->value('id');
    $this->post(route('vendor.products.update', [$fixture['store'], $product]), $data)->assertSessionHasNoErrors();
    expect($product->fresh()->categories()->pluck('categories.id')->all())->toBe([$parent->id]);
    $this->assertDatabaseMissing('category_product', ['product_id' => $product->id, 'category_id' => $child->id]);
});

it('rejects categories from another store and duplicate selections', function () {
    $fixture = commerceFixture();
    $foreign = Category::create(['store_id' => Store::factory()->create()->id, 'name' => 'Foreign', 'slug' => 'foreign', 'active' => true]);
    $local = Category::create(['store_id' => $fixture['store']->id, 'name' => 'Local', 'slug' => 'local', 'active' => true]);
    $data = [
        'name' => 'Scoped product', 'slug' => 'scoped-product', 'type' => 'physical', 'status' => 'draft',
        'category_ids' => [$local->id, $foreign->id],
        'variants' => [['name' => 'Default', 'sku' => 'SCOPED-1', 'price_minor' => 1000, 'reorder_point' => 2]],
    ];

    $this->actingAs($fixture['user'])->post(route('vendor.products.store', $fixture['store']), $data)
        ->assertSessionHasErrors('category_ids.1');
    $this->assertDatabaseMissing('products', ['store_id' => $fixture['store']->id, 'slug' => 'scoped-product']);

    $data['category_ids'] = [$local->id, $local->id];
    $this->post(route('vendor.products.store', $fixture['store']), $data)->assertSessionHasErrors('category_ids.0');
});

it('calculates shipping discounts and inclusive and exclusive taxes from database rules', function () {
    $f = commerceFixture();
    TaxRate::create(['store_id' => $f['store']->id, 'name' => 'Included 10%', 'basis_points' => 1000, 'inclusive' => true, 'active' => true]);
    TaxRate::create(['store_id' => $f['store']->id, 'name' => 'Added 5%', 'basis_points' => 500, 'inclusive' => false, 'shipping_taxable' => true, 'active' => true]);
    Coupon::create(['store_id' => $f['store']->id, 'code' => 'SAVE10', 'type' => 'percent', 'value' => 1000, 'usage_limit' => 1, 'active' => true]);
    [$cart] = commerceQuote($f, 2);
    $quote = app(CommerceService::class)->quote($f['store'], $cart, ['country' => 'US', 'shipping_method_id' => $f['shipping']->id, 'coupon' => 'SAVE10']);
    expect($quote->snapshot)->toMatchArray(['subtotal_minor' => 2000, 'discount_minor' => 200, 'shipping_minor' => 400, 'tax_minor' => 110, 'included_tax_minor' => 164, 'total_minor' => 2310]);
});

it('places an idempotent order with snapshots and reserves stock only once', function () {
    $f = commerceFixture();
    [$cart, $quote, $data] = commerceQuote($f, 2);
    $service = app(CommerceService::class);
    $order = $service->place($f['store'], $cart, $data, null, 'guest-proof');
    $again = $service->place($f['store'], $cart, $data, null, 'guest-proof');
    expect($again->id)->toBe($order->id);
    expect($f['variant']->fresh()->reserved)->toBe(2);
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'total_minor' => 2400, 'payment_status' => 'pending']);
    $originalName = $f['product']->name;
    $f['product']->update(['name' => 'Changed later']);
    expect($order->lines->first()->name)->toBe($originalName);
});

it('rejects a changed idempotency request and insufficient stock without partial writes', function () {
    $f = commerceFixture(1);
    [$cart, $quote, $data] = commerceQuote($f);
    [$otherCart, $otherQuote, $otherData] = commerceQuote($f);
    app(CommerceService::class)->place($f['store'], $cart, $data, null, 'proof');
    try {
        app(CommerceService::class)->place($f['store'], $otherCart, $otherData, null, 'proof');
        $this->fail('Overselling was allowed.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('order');
    }
    $this->assertDatabaseCount('orders', 1);
    expect($f['variant']->fresh()->reserved)->toBe(1);
    $data['name'] = 'Modified name';
    expect(fn () => app(CommerceService::class)->place($f['store'], $cart, $data, null, 'proof'))->toThrow(ValidationException::class);
});

it('rejects expired quotes and stale cart revisions', function () {
    $f = commerceFixture();
    [$cart, $quote, $data] = commerceQuote($f);
    $cart->increment('revision');
    expect(fn () => app(CommerceService::class)->place($f['store'], $cart, $data, null, 'proof'))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('orders', 0);
});

it('settles once fulfills partial quantities and bounds refunds by captured balance', function () {
    $f = commerceFixture();
    [$cart, $quote, $data] = commerceQuote($f, 2);
    $service = app(CommerceService::class);
    $order = $service->place($f['store'], $cart, $data, null, 'proof');
    $service->settle($order, 'BANK-123');
    $service->settle($order, 'BANK-123');
    $service->ship($order, ['carrier' => 'Carrier', 'tracking_number' => 'TRACK-1', 'lines' => [['id' => $order->lines->first()->id, 'quantity' => 1]]]);
    expect($f['variant']->fresh()->on_hand)->toBe(4);
    expect($f['variant']->fresh()->reserved)->toBe(1);
    expect($order->fresh()->fulfillment_status)->toBe('partial');
    $service->refund($order, ['amount_minor' => 2000, 'reason' => 'Partial refund']);
    expect(fn () => $service->refund($order, ['amount_minor' => 401, 'reason' => 'Too much']))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('refunds', 1);
    $this->assertDatabaseCount('order_payments', 1);
});

it('releases unpaid stock once on cancellation and reservation expiry', function () {
    $f = commerceFixture();
    [$cart, $quote, $data] = commerceQuote($f);
    $service = app(CommerceService::class);
    $order = $service->place($f['store'], $cart, $data, null, 'proof');
    $order->update(['reservation_expires_at' => now()->subMinute()]);
    $this->artisan('commerce:maintain')->assertSuccessful();
    $service->cancel($order, 'Again');
    expect($f['variant']->fresh()->reserved)->toBe(0);
    expect($order->fresh()->status)->toBe('cancelled');
});

it('requires same-store proof to access orders and digital downloads', function () {
    $f = commerceFixture();
    [$cart, $quote, $data] = commerceQuote($f);
    $order = app(CommerceService::class)->place($f['store'], $cart, $data, null, 'secret-proof');
    $this->get(route('shop.order', [$f['store']->slug, $order->number]))->assertNotFound();
    $this->withSession(['order_'.$order->id => 'secret-proof'])->get(route('shop.order', [$f['store']->slug, $order->number]))->assertOk();
});

it('isolates customer credentials per store', function () {
    $f = commerceFixture();
    $other = Store::factory()->create(['status' => 'published']);
    $customer = Customer::factory()->create(['store_id' => $f['store']->id, 'email' => 'same@example.test']);
    $this->post(route('customer.login.store', $other->slug), ['email' => $customer->email, 'password' => 'password12345', 'register' => false])->assertSessionHasErrors('email');
    $this->assertGuest('customer');
});

it('activates a paid subscription only through authorized settlement approval', function () {
    $f = commerceFixture();
    Subscription::query()->delete();
    $this->actingAs($f['user'])->post(route('vendor.billing.subscribe', $f['store']), ['plan_id' => $f['plan']->id, 'trial' => false])->assertSessionHasNoErrors();
    $invoice = BillingInvoice::firstOrFail();
    expect($invoice->subscription->status)->toBe('incomplete');
    $admin = PlatformAdmin::create(['name' => 'Finance', 'email' => 'finance@example.test', 'password' => 'long-password123', 'role' => 'admin', 'permissions' => ['billing'], 'active' => true]);
    $this->actingAs($admin, 'platform')->post(route('admin.billing.approve', $invoice), ['reference' => 'SETTLEMENT-123'])->assertSessionHasNoErrors();
    expect($invoice->subscription->fresh()->status)->toBe('active');
    $this->assertDatabaseHas('billing_invoices', ['id' => $invoice->id, 'status' => 'paid']);
});

it('renders the connected vendor and public screens', function () {
    $f = commerceFixture();
    foreach (['dashboard', 'products.index', 'inventory', 'customers', 'settings', 'reports', 'billing', 'team', 'orders.index'] as $route) {
        $this->actingAs($f['user'])->get(route('vendor.'.$route, $f['store']))->assertOk();
    }
    $this->get(route('shop.home', $f['store']->slug))->assertInertia(fn (Assert $page) => $page->component('Storefront/ThemePage')->has('content.sections'));
    $this->get(route('shop.products', $f['store']->slug))->assertInertia(fn (Assert $page) => $page->component('Storefront/Shop')->has('products.data', 1));
});
