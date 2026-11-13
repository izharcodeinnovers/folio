<?php

use App\Models\Customer;
use App\Models\PlatformAdmin;
use App\Models\Subscription;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\CommerceService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

it('denies unrelated modules to warehouse staff while retaining their order workspace', function () {
    $f = commerceFixture();
    $user = User::factory()->create();
    TenantMembership::create(['tenant_id' => $f['store']->tenant_id, 'user_id' => $user->id, 'role' => 'warehouse', 'store_ids' => [$f['store']->id], 'permissions' => ['orders', 'inventory']]);
    $this->actingAs($user)->get(route('vendor.resources.index', [$f['store'], 'coupons']))->assertForbidden();
    $this->get(route('vendor.products.index', $f['store']))->assertForbidden();
    $this->get(route('vendor.orders.index', $f['store']))->assertOk();
});

it('enforces one owned store even when the subscription permits more', function () {
    $f = commerceFixture();
    $subscription = Subscription::where('tenant_id', $f['store']->tenant_id)->firstOrFail();
    $terms = $subscription->terms;
    $terms['entitlements']['stores'] = 1;
    $subscription->update(['terms' => $terms]);
    $this->actingAs($f['user'])->post(route('vendor.stores.store'), ['name' => 'Another store', 'slug' => 'another-store'])->assertSessionHasErrors('store');
    $this->assertDatabaseCount('stores', 1);
});

it('preserves staff access limits when invitations reserve the final slot', function () {
    $f = commerceFixture();
    $subscription = Subscription::where('tenant_id', $f['store']->tenant_id)->firstOrFail();
    $terms = $subscription->terms;
    $terms['entitlements']['staff'] = 1;
    $subscription->update(['terms' => $terms]);
    $this->actingAs($f['user'])->post(route('vendor.team.invite', $f['store']), ['email' => 'first@example.test', 'role' => 'warehouse'])->assertSessionHasNoErrors();
    $this->post(route('vendor.team.invite', $f['store']), ['email' => 'second@example.test', 'role' => 'warehouse'])->assertSessionHasErrors('subscription');
    $this->assertDatabaseCount('invitations', 1);
});

it('allows vendor billing recovery while suspended but closes customer access', function () {
    $f = commerceFixture();
    $f['store']->tenant->update(['status' => 'suspended']);
    $this->actingAs($f['user'])->get(route('vendor.billing', $f['store']))->assertOk();
    $this->get(route('shop.home', $f['store']->slug))->assertNotFound();
    $customer = Customer::factory()->create(['store_id' => $f['store']->id]);
    $this->post(route('customer.login.store', $f['store']->slug), ['email' => $customer->email, 'password' => 'password12345', 'register' => false])->assertNotFound();
});

it('prevents the final Admin from losing recovery access', function () {
    $admin = PlatformAdmin::create(['name' => 'Administrator', 'email' => 'admin@example.test', 'password' => 'StrongPassword123', 'role' => 'admin', 'active' => true]);
    $this->actingAs($admin, 'platform')->patch(route('admin.resources.update', ['staff', $admin->id]), ['name' => $admin->name, 'email' => $admin->email, 'role' => 'admin', 'permission_group' => 'all', 'active' => false])->assertSessionHasErrors('role');
    expect($admin->fresh()->active)->toBeTrue();
});

it('adds product quantities but never exceeds available stock', function () {
    $f = commerceFixture(3);
    $url = route('shop.cart.store', $f['store']->slug);
    $data = ['product_variant_id' => $f['variant']->id, 'quantity' => 1];
    $this->post($url, $data)->assertSessionHasNoErrors();
    $this->post($url, $data)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('cart_lines', ['product_variant_id' => $f['variant']->id, 'quantity' => 2]);
    $this->post($url, array_replace($data, ['quantity' => 2]))->assertSessionHasErrors('quantity');
    $this->assertDatabaseHas('cart_lines', ['product_variant_id' => $f['variant']->id, 'quantity' => 2]);
});

it('allows a vendor to cancel a pending subscription and choose another plan', function () {
    $f = commerceFixture();
    Subscription::query()->delete();
    $this->actingAs($f['user'])->post(route('vendor.billing.subscribe', $f['store']), ['plan_id' => $f['plan']->id, 'trial' => false])->assertSessionHasNoErrors();
    $subscription = Subscription::firstOrFail();
    $this->post(route('vendor.billing.cancel', [$f['store'], $subscription]))->assertSessionHasNoErrors();
    expect($subscription->fresh()->status)->toBe('cancelled');
    $this->assertDatabaseHas('billing_invoices', ['subscription_id' => $subscription->id, 'status' => 'cancelled']);
    $this->post(route('vendor.billing.subscribe', $f['store']), ['plan_id' => $f['plan']->id, 'trial' => false])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('subscriptions', 2);
});

it('grants expiring guest order access only through a signed email link', function () {
    $f = commerceFixture();
    [$cart, $quote, $data] = commerceQuote($f);
    $order = app(CommerceService::class)->place($f['store'], $cart, $data, null, 'private-proof');
    $this->get(route('shop.order.access', [$f['store']->slug, $order->number]))->assertForbidden();
    $url = URL::temporarySignedRoute('shop.order.access', now()->addMinutes(15), ['store' => $f['store']->slug, 'number' => $order->number]);
    $this->get($url)->assertRedirect(route('shop.order', [$f['store']->slug, $order->number]));
    $this->get(route('shop.order', [$f['store']->slug, $order->number]))->assertOk();
    $this->travel(61)->minutes();
    $this->get(route('shop.order', [$f['store']->slug, $order->number]))->assertNotFound();
});

it('audits the routed vendor identity when the browser also has a platform session', function () {
    $f = commerceFixture();
    $admin = PlatformAdmin::create(['name' => 'Administrator', 'email' => 'platform@example.test', 'password' => 'StrongPassword123', 'role' => 'admin', 'active' => true]);
    Auth::guard('platform')->login($admin);
    $this->actingAs($f['user'])->post(route('vendor.resources.store', [$f['store'], 'categories']), ['name' => 'Category', 'slug' => 'category', 'active' => true])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('audit_logs', ['store_id' => $f['store']->id, 'action' => 'categories.saved', 'actor' => 'vendor:'.$f['user']->email]);
});
