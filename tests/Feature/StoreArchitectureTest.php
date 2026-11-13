<?php

use App\Models\Customer;
use App\Models\GatewayAccount;
use App\Models\Invitation;
use App\Models\NotificationDelivery;
use App\Models\PlatformAdmin;
use App\Models\PlatformSetting;
use App\Models\Store;
use App\Models\StoreType;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\CommerceService;
use App\Services\ProvisionTenant;
use App\Services\StoreArchitectureAudit;
use App\Services\StoreFeatures;
use Database\Seeders\DefaultUsersSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\ThemeSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function architectureAdmin(): PlatformAdmin
{
    return PlatformAdmin::create(['name' => 'Administrator', 'email' => 'administrator@example.test', 'password' => 'SecretPassword123!', 'role' => 'admin', 'active' => true, 'permissions' => []]);
}

function architectureSignup(array $overrides = []): array
{
    return array_replace(['name' => 'Store Owner', 'email' => 'owner@example.test', 'password' => 'SecretPassword123!', 'password_confirmation' => 'SecretPassword123!', 'store_name' => 'Fresh Market', 'slug' => 'fresh-market', 'store_type_id' => StoreType::where('slug', 'grocery')->value('id')], $overrides);
}

it('registers a vendor with a selected type and one owned store while ignoring privileged input', function () {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    $this->post(route('vendor.register.store'), architectureSignup(['user_id' => 99999, 'tenant_id' => 99999, 'role' => 'admin', 'settings' => ['payment_methods' => ['unsafe']]]))->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $owner = User::where('email', 'owner@example.test')->firstOrFail();
    $store = $owner->store()->firstOrFail();
    expect($store->slug)->toBe('fresh-market');
    expect($store->storeType->slug)->toBe('grocery');
    expect($store->settings['payment_methods'])->toBe(['offline', 'cod']);
    $this->assertDatabaseHas('tenant_memberships', ['tenant_id' => $store->tenant_id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'active']);
    $this->assertDatabaseCount('stores', 1);
    $this->assertDatabaseCount('platform_admins', 0);
    $this->assertAuthenticatedAs($owner, 'web');
});

it('shows only active store types and explains an existing owned store', function () {
    $inactive = StoreType::factory()->create(['is_active' => false, 'name' => 'Discontinued']);
    $this->get(route('vendor.register'))->assertInertia(fn (Assert $page) => $page->component('Vendor/Register')->where('types', fn ($types) => ! collect($types)->contains('id', $inactive->id)));
    $f = commerceFixture();
    $this->actingAs($f['user'])->get(route('vendor.register'))->assertInertia(fn (Assert $page) => $page->where('existingStore.id', $f['store']->id));
});

it('rejects reserved and invalid subdomains without leaving orphan accounts', function (string $slug) {
    $this->post(route('vendor.register.store'), architectureSignup(['slug' => $slug]))->assertSessionHasErrors('slug');
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('tenants', 0);
    $this->assertDatabaseCount('stores', 0);
})->with(['admin', 'www', 'api', 'support', '-leading', 'trailing-', 'two.labels', str_repeat('a', 64)]);

it('normalizes vendor email and subdomain and rejects inactive or duplicate selections', function () {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    $inactive = StoreType::factory()->create(['is_active' => false]);
    $this->post(route('vendor.register.store'), architectureSignup(['store_type_id' => $inactive->id]))->assertSessionHasErrors('store_type_id');
    $store = Store::factory()->create(['slug' => 'taken']);
    $this->post(route('vendor.register.store'), architectureSignup(['slug' => 'TAKEN']))->assertSessionHasErrors('slug');
    $this->post(route('vendor.register.store'), architectureSignup(['email' => ' OWNER@EXAMPLE.TEST ', 'slug' => 'FRESH-MARKET']))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => 'owner@example.test']);
    $this->assertDatabaseHas('stores', ['slug' => 'fresh-market']);
});

it('prevents a second store through onboarding and legacy creation even with an unlimited plan', function () {
    $f = commerceFixture();
    $this->actingAs($f['user'])->post(route('vendor.register.store'), architectureSignup(['slug' => 'second-store']))->assertSessionHasErrors('store_name');
    $this->post(route('vendor.stores.store'), ['name' => 'Second store', 'slug' => 'second-store'])->assertSessionHasErrors('store');
    expect(app(ProvisionTenant::class)->handle($f['user'])->id)->toBe($f['store']->id);
    $this->assertDatabaseCount('stores', 1);
    $this->assertDatabaseCount('tenants', 1);
});

it('enforces the single owner constraint in MySQL even when provisioning checks are bypassed', function () {
    $f = commerceFixture();
    expect(fn () => Store::factory()->create(['user_id' => $f['user']->id]))->toThrow(UniqueConstraintViolationException::class);
    $this->assertDatabaseCount('stores', 1);
});

it('gives Admin complete access and rejects management through a tenant host', function () {
    $admin = architectureAdmin();
    $store = Store::factory()->create(['status' => 'published']);
    $this->actingAs($admin, 'platform')->get(route('admin.dashboard'))->assertOk();
    $this->get(route('admin.resources.index', 'staff'))->assertOk();
    $this->get(route('admin.store-types.index'))->assertOk();
    $this->get(route('admin.stores.index'))->assertOk();
    $this->get($store->storefront_url.'/admin/dashboard')->assertNotFound();
    $this->get('/platform/dashboard')->assertNotFound();
});

it('denies vendor and customer guards access to the Admin panel', function () {
    $f = commerceFixture();
    $this->actingAs($f['user'], 'web')->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    Auth::guard('web')->logout();
    $customer = Customer::factory()->create(['store_id' => $f['store']->id]);
    $this->actingAs($customer, 'customer')->get(route('admin.stores.index'))->assertRedirect(route('admin.login'));
});

it('creates edits views filters and archives store types without losing store classifications', function () {
    $this->actingAs(architectureAdmin(), 'platform');
    $data = ['name' => 'Bookshops', 'slug' => 'bookshops', 'description' => 'Books and stationery', 'icon' => 'bag', 'features' => array_fill_keys(StoreFeatures::MODULES, true), 'is_active' => true, 'sort_order' => 7];
    $this->post(route('admin.store-types.store'), $data)->assertSessionHasNoErrors();
    $type = StoreType::where('slug', 'bookshops')->firstOrFail();
    $store = Store::factory()->create(['store_type_id' => $type->id]);
    $data['name'] = 'Independent bookshops';
    $data['features']['marketing'] = false;
    $this->patch(route('admin.store-types.update', $type), $data)->assertSessionHasNoErrors();
    $this->get(route('admin.store-types.show', $type))->assertInertia(fn (Assert $page) => $page->where('type.stores_count', 1));
    $this->get(route('admin.store-types.index', ['search' => 'Independent']))->assertInertia(fn (Assert $page) => $page->has('types.data', 1));
    $this->delete(route('admin.store-types.destroy', $type))->assertSessionHasNoErrors();
    expect($type->fresh()->is_active)->toBeFalse();
    expect($store->fresh()->store_type_id)->toBe($type->id);
    $this->assertDatabaseHas('audit_logs', ['action' => 'store_type.archived', 'subject' => (string) $type->id]);
});

it('rejects unknown feature settings and enforces disabled modules on reads writes and API access', function () {
    $f = commerceFixture();
    $type = $f['store']->storeType;
    $features = $type->features;
    $features['marketing'] = false;
    $features['shipping'] = false;
    $features['api'] = false;
    $type->update(['features' => $features, 'is_active' => false]);
    $this->actingAs($f['user'])->get(route('vendor.dashboard', $f['store']))->assertOk();
    $this->get(route('vendor.marketing', $f['store']))->assertForbidden();
    $this->post(route('vendor.resources.store', [$f['store'], 'coupons']), ['code' => 'BYPASS'])->assertForbidden();
    $this->get(route('vendor.resources.index', [$f['store'], 'shipping']))->assertForbidden();
    $this->post(route('vendor.api-tokens.store', $f['store']), ['name' => 'Bypass'])->assertForbidden();
    $this->actingAs(architectureAdmin(), 'platform')->post(route('admin.store-types.store'), ['name' => 'Unsafe', 'slug' => 'unsafe', 'icon' => 'bag', 'features' => $features + ['admin' => true], 'is_active' => true, 'sort_order' => 0])->assertSessionHasErrors('features');
    $this->assertDatabaseMissing('store_types', ['slug' => 'unsafe']);
});

it('isolates storefront products customer identities and vendor mutations by the host', function () {
    $a = commerceFixture();
    $b = commerceFixture();
    $a['store']->update(['name' => 'Fresh Market']);
    $b['store']->update(['name' => 'Food Corner']);
    $this->get($a['store']->storefront_url)->assertInertia(fn (Assert $page) => $page->component('Storefront/ThemePage')->where('store.name', 'Fresh Market'));
    $this->get(route('shop.products', $a['store']))->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.id', $a['product']->id));
    $this->get($b['store']->storefront_url)->assertInertia(fn (Assert $page) => $page->component('Storefront/ThemePage')->where('store.name', 'Food Corner'));
    $this->get(route('shop.products', $b['store']))->assertInertia(fn (Assert $page) => $page->where('products.data.0.id', $b['product']->id));
    $this->actingAs($a['user'])->get(route('vendor.dashboard', $b['store']))->assertNotFound();
    $this->delete(route('vendor.products.destroy', [$b['store'], $a['product']]))->assertNotFound();
    $this->assertModelExists($a['product']);
    $customer = Customer::factory()->create(['store_id' => $a['store']->id]);
    $this->actingAs($customer, 'customer')->get(route('customer.account', $b['store']))->assertForbidden();
});

it('rejects forged reserved nested and unknown hosts', function (string $host) {
    $this->get('http://'.$host.'/')->assertNotFound();
})->with(['attacker.example', 'admin.localhost', 'www.localhost', 'unknown.localhost', 'nested.store.localhost']);

it('uses a one-time host-scoped sign-in handoff instead of a shared session cookie', function () {
    $f = commerceFixture();
    $other = commerceFixture();
    $response = $this->actingAs($f['user'])->get(route('dashboard'));
    $url = $response->headers->get('Location');
    expect($url)->toStartWith($f['store']->vendor_url.'/session/');
    $token = basename($url);
    $this->get(route('vendor.session', [$other['store'], $token]))->assertForbidden();
    $this->assertDatabaseCount('vendor_login_tokens', 1);
    Auth::guard('web')->logout();
    $this->get($url)->assertRedirect(route('vendor.dashboard', $f['store']));
    $this->assertAuthenticatedAs($f['user'], 'web');
    $this->assertDatabaseCount('vendor_login_tokens', 0);
    $this->get($url)->assertForbidden();
    expect(config('session.domain'))->toBeNull();
});

it('expires vendor handoffs and rejects sign-in to a different owned store', function () {
    $a = commerceFixture();
    $b = commerceFixture();
    $url = $this->actingAs($a['user'])->get(route('dashboard'))->headers->get('Location');
    $this->travel(2)->minutes();
    $this->get($url)->assertForbidden();
    Auth::guard('web')->logout();
    $this->post(route('vendor.login.store', $b['store']), ['email' => $a['user']->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest('web');
});

it('prevents vendors from changing immutable subdomains or restoring their suspended store', function () {
    $f = commerceFixture();
    $f['store']->update(['status' => 'suspended']);
    $this->actingAs($f['user'])->patch(route('vendor.settings.update', $f['store']), ['status' => 'published', 'slug' => 'new-address'])->assertForbidden();
    $this->get(route('shop.home', $f['store']))->assertNotFound();
    expect($f['store']->fresh()->slug)->toBe($f['store']->slug);
});

it('lets Admin review and suspend vendors while preserving orders and rejecting ownership edits', function () {
    $f = commerceFixture();
    $this->actingAs(architectureAdmin(), 'platform');
    $this->get(route('admin.vendors.index', ['search' => $f['user']->email]))->assertInertia(fn (Assert $page) => $page->has('vendors.data', 1));
    $this->get(route('admin.vendors.show', $f['user']))->assertOk();
    $data = ['name' => 'Reviewed store', 'store_type_id' => $f['store']->store_type_id, 'status' => 'suspended', 'tenant_status' => 'suspended', 'reason' => 'Compliance review', 'settings' => ['about' => 'Reviewed']];
    $this->patch(route('admin.stores.update', $f['store']->id), $data + ['user_id' => 99])->assertSessionHasErrors('user_id');
    $this->patch(route('admin.stores.update', $f['store']->id), $data)->assertSessionHasNoErrors();
    expect($f['store']->fresh()->status)->toBe('suspended');
    expect($f['store']->tenant->fresh()->status)->toBe('suspended');
    $this->assertDatabaseHas('audit_logs', ['store_id' => $f['store']->id, 'action' => 'admin.store_updated']);
    $this->get(route('shop.home', $f['store']))->assertNotFound();
});

it('sends private vendor recovery links and exports real paid sales', function () {
    $f = commerceFixture();
    Notification::fake();
    $this->actingAs(architectureAdmin(), 'platform')->post(route('admin.vendors.recovery', $f['user']))->assertSessionHasNoErrors();
    Notification::assertSentTo($f['user'], ResetPassword::class);
    $this->get(route('admin.reports'))->assertInertia(fn (Assert $page) => $page->component('Admin/Reports')->where('metrics.vendors', 1));
    $this->get(route('admin.reports', ['export' => 1]))->assertDownload('sales.csv');
});

it('reports conflicting ownership without modifying records', function () {
    $f = commerceFixture();
    $member = TenantMembership::where('tenant_id', $f['store']->tenant_id)->firstOrFail();
    $member->update(['status' => 'revoked']);
    expect(app(StoreArchitectureAudit::class)->issues())->toContain('Store '.$f['store']->id.': missing active owner membership.');
    $this->artisan('commerce:architecture-audit')->assertFailed();
    expect($member->fresh()->status)->toBe('revoked');
});

it('seeds only Admin outside local environments and preserves existing credentials', function () {
    $environment = app()->environment();
    config(['seeding.default_users_password' => 'PrivateProduction123!']);
    app()->instance('env', 'production');
    try {
        app(DefaultUsersSeeder::class)->run();
        app(DefaultUsersSeeder::class)->run();
        $this->assertDatabaseCount('platform_admins', 1);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('customers', 0);
    } finally {
        app()->instance('env', $environment);
    }
});

it('persists global settings and actually closes vendor registration', function () {
    $this->actingAs(architectureAdmin(), 'platform')->patch(route('admin.settings.update'), ['brand_name' => 'Merchant Collective', 'support_email' => 'support@example.test', 'vendor_registration_enabled' => false, 'notifications_enabled' => true])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('platform_settings', ['brand_name' => 'Merchant Collective', 'vendor_registration_enabled' => false]);
    $this->get(route('vendor.register'))->assertInertia(fn (Assert $page) => $page->where('registrationEnabled', false));
    $this->post(route('vendor.register.store'), architectureSignup())->assertForbidden();
    $this->assertDatabaseCount('users', 0);
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('platformSettings.brand_name', 'Merchant Collective'));
});

it('encrypts gateway credentials never shares secrets and preserves them on metadata updates', function () {
    $this->actingAs(architectureAdmin(), 'platform')->post(route('admin.gateways.store'), ['name' => 'Provider account', 'provider' => 'provider', 'environment' => 'sandbox', 'api_key' => 'private-provider-key', 'webhook_secret' => 'private-webhook-secret'])->assertSessionHasNoErrors();
    $gateway = GatewayAccount::firstOrFail();
    expect(DB::table('gateway_accounts')->value('credentials'))->not->toContain('private-provider-key');
    expect($gateway->credentials['api_key'])->toBe('private-provider-key');
    $this->get(route('admin.gateways.index'))->assertInertia(fn (Assert $page) => $page->missing('accounts.data.0.credentials'));
    $this->patch(route('admin.gateways.update', $gateway), ['name' => 'Updated account', 'provider' => 'provider', 'environment' => 'live'])->assertSessionHasNoErrors();
    expect($gateway->fresh()->credentials['webhook_secret'])->toBe('private-webhook-secret');
    $this->assertDatabaseMissing('audit_logs', ['subject' => 'private-provider-key']);
    $this->delete(route('admin.gateways.destroy', $gateway))->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('gateway_accounts', ['id' => $gateway->id]);
});

it('blocks Admin credential actions against store-owned gateway accounts', function () {
    $f = commerceFixture();
    $gateway = GatewayAccount::create(['store_id' => $f['store']->id, 'name' => 'Store private account', 'provider' => 'provider', 'credentials' => ['api_key' => 'store-secret']]);
    $this->actingAs(architectureAdmin(), 'platform')->delete(route('admin.gateways.destroy', $gateway))->assertNotFound();
    $this->assertModelExists($gateway);
});

it('pauses queued notification delivery without discarding messages', function () {
    Mail::fake();
    PlatformSetting::forceCreate(['id' => 1, 'brand_name' => 'Test platform', 'notifications_enabled' => false]);
    $delivery = NotificationDelivery::create(['event_key' => 'test:pause', 'recipient' => 'customer@example.test', 'subject' => 'Test notification', 'body' => 'A queued notification']);
    $this->artisan('commerce:maintain')->assertSuccessful();
    expect($delivery->fresh()->status)->toBe('pending');
    Mail::assertNothingSent();
});

it('redirects legacy storefront URLs and safely renews valid legacy email signatures', function () {
    $f = commerceFixture();
    [$cart, $quote, $data] = commerceQuote($f);
    $order = app(CommerceService::class)->place($f['store'], $cart, $data, null, 'legacy-proof');
    $this->get(route('legacy.shop', ['store' => $f['store']->slug, 'path' => 'products', 'search' => 'test']))->assertRedirect($f['store']->storefront_url.'/products?search=test');
    $url = URL::temporarySignedRoute('legacy.shop', now()->addMinutes(15), ['store' => $f['store']->slug, 'path' => 'order-access/'.$order->number]);
    $redirect = $this->get($url);
    $this->get($redirect->headers->get('Location'))->assertRedirect(route('shop.order', [$f['store']->slug, $order->number]));
    $this->get($url.'&tampered=1')->assertForbidden();
    $this->actingAs($f['user'])->get('/app/stores/'.$f['store']->id.'/dashboard')->assertRedirect();
});

it('rejects cross-store customer ownership even at the checkout service boundary', function () {
    $f = commerceFixture();
    $other = Customer::factory()->create();
    [$cart, $quote, $data] = commerceQuote($f);
    expect(fn () => app(CommerceService::class)->place($f['store'], $cart, $data, $other->id, 'proof'))->toThrow(ValidationException::class, 'This customer does not belong to the store.');
    $this->assertDatabaseCount('orders', 0);
});

it('revokes existing API credentials when the store type disables API access', function () {
    $f = commerceFixture();
    $token = $f['user']->createToken('existing', ['store:'.$f['store']->id.':products.read']);
    $features = $f['store']->storeType->features;
    $features['api'] = false;
    $f['store']->storeType->update(['features' => $features]);
    $this->withToken($token->plainTextToken)->getJson('/api/v1/stores/'.$f['store']->id.'/products')->assertForbidden();
});

it('registers invited staff without another owned store and keeps verification and scope checks', function () {
    $f = commerceFixture();
    Notification::fake();
    $token = 'private-staff-invitation-token';
    Invitation::create(['tenant_id' => $f['store']->tenant_id, 'email' => 'staff@example.test', 'role' => 'warehouse', 'permissions' => ['orders', 'inventory'], 'store_ids' => [$f['store']->id], 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay()]);
    $this->get(route('invitations.accept', $token))->assertRedirect(route('invitations.join', $token));
    $this->post(route('invitations.join.store', $token), ['name' => 'New teammate', 'email' => 'staff@example.test', 'password' => 'StaffSecret123!', 'password_confirmation' => 'StaffSecret123!'])->assertSessionHasNoErrors()->assertRedirect(route('invitations.accept', $token));
    $staff = User::where('email', 'staff@example.test')->firstOrFail();
    Notification::assertSentTo($staff, VerifyEmail::class);
    $this->post(route('invitations.store', $token))->assertSessionHasNoErrors();
    $this->assertDatabaseCount('stores', 1);
    expect($staff->store)->toBeNull();
    $staff->markEmailAsVerified();
    $this->actingAs($staff)->get(route('vendor.orders.index', $f['store']))->assertOk();
    $this->get(route('vendor.products.index', $f['store']))->assertForbidden();
    $this->assertDatabaseHas('tenant_memberships', ['user_id' => $staff->id, 'role' => 'warehouse', 'status' => 'active']);
});

it('logs customers out and invalidates their store session without dereferencing a signed-out identity', function () {
    $f = commerceFixture();
    $customer = Customer::factory()->create(['store_id' => $f['store']->id]);
    $this->actingAs($customer, 'customer')->withSession(['private-cart-proof' => 'private'])->post(route('customer.logout', $f['store']))->assertRedirect(route('shop.home', $f['store']))->assertSessionMissing('private-cart-proof');
    $this->assertGuest('customer');
    $this->get(route('customer.account', $f['store']))->assertRedirect(route('customer.login', $f['store']));
});
