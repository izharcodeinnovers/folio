<?php

use App\Models\Customer;
use App\Models\PlatformAdmin;
use App\Models\Store;
use App\Models\User;
use App\Services\AccessService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DefaultUsersSeeder;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    config(['seeding.default_users_password' => null]);
});

it('seeds verified users with separate identity boundaries and an owner membership', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('platform_admins', 1);
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('customers', 1);
    $this->assertDatabaseHas('platform_admins', ['email' => 'admin@example.com', 'role' => 'admin', 'active' => true]);
    $admin = PlatformAdmin::where('email', 'admin@example.com')->firstOrFail();
    expect($admin->permissions)->toBe(AccessService::PLATFORM_ADMIN_PERMISSIONS);
    $vendor = User::where('email', 'vendor@example.com')->firstOrFail();
    expect($vendor->hasVerifiedEmail())->toBeTrue();
    $store = Store::where('slug', 'default-store')->firstOrFail();
    $store->update(['status' => 'published']);
    $this->assertDatabaseHas('tenant_memberships', ['tenant_id' => $store->tenant_id, 'user_id' => $vendor->id, 'role' => 'owner', 'status' => 'active']);
    $this->assertDatabaseHas('customers', ['email' => 'customer@example.com', 'store_id' => $store->id, 'status' => 'active']);
    expect(Customer::firstOrFail()->email_verified_at)->not->toBeNull();
});

it('is repeatable without duplicating records or resetting existing passwords and store settings', function () {
    $this->seed(DefaultUsersSeeder::class);
    $vendor = User::where('email', 'vendor@example.com')->firstOrFail();
    $vendor->update(['password' => 'VendorChanged123!']);
    $admin = PlatformAdmin::where('email', 'admin@example.com')->firstOrFail();
    $admin->update(['password' => 'AdminChanged123!']);
    $customer = Customer::firstOrFail();
    $customer->update(['password' => 'CustomerChanged123!']);
    $store = Store::where('slug', 'default-store')->firstOrFail();
    $store->update(['status' => 'published']);
    $store->update(['name' => 'My customized store']);

    $this->seed(DefaultUsersSeeder::class);

    $this->assertDatabaseCount('platform_admins', 1);
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('customers', 1);
    $this->assertDatabaseCount('tenants', 1);
    $this->assertDatabaseCount('stores', 1);
    $this->assertDatabaseCount('tenant_memberships', 1);
    expect(Hash::check('VendorChanged123!', $vendor->fresh()->password))->toBeTrue();
    expect(Hash::check('AdminChanged123!', $admin->fresh()->password))->toBeTrue();
    expect(Hash::check('CustomerChanged123!', $customer->fresh()->password))->toBeTrue();
    expect($store->fresh()->name)->toBe('My customized store');
});

it('authenticates the seeded Admin with full administration access', function () {
    $this->seed(DefaultUsersSeeder::class);

    $this->post(route('admin.login.store'), ['email' => 'admin@example.com', 'password' => DefaultUsersSeeder::LOCAL_PASSWORD])->assertSessionHasNoErrors()->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs(PlatformAdmin::where('email', 'admin@example.com')->firstOrFail(), 'platform');
    $this->assertGuest('web');
    $this->assertGuest('customer');
    $this->get(route('admin.dashboard'))->assertInertia(fn (Assert $page) => $page->component('Platform/Dashboard'));
    $this->get(route('admin.resources.index', 'staff'))->assertOk();
});

it('keeps Admin authentication separate from vendor and customer guards', function () {
    $this->seed(DefaultUsersSeeder::class);

    $this->post(route('admin.login.store'), ['email' => 'admin@example.com', 'password' => DefaultUsersSeeder::LOCAL_PASSWORD])->assertSessionHasNoErrors()->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs(PlatformAdmin::where('email', 'admin@example.com')->firstOrFail(), 'platform');
    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('admin.billing'))->assertOk();
    $this->get(route('admin.resources.index', 'tenants'))->assertOk();
    $this->get(route('admin.resources.index', 'staff'))->assertOk();
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('authenticates the vendor as the owner of only its own organization', function () {
    $this->seed(DefaultUsersSeeder::class);
    $store = Store::where('slug', 'default-store')->firstOrFail();
    $store->update(['status' => 'published']);
    $otherStore = Store::factory()->create(['status' => 'published']);

    $this->post(route('login'), ['email' => 'vendor@example.com', 'password' => DefaultUsersSeeder::LOCAL_PASSWORD])->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs(User::where('email', 'vendor@example.com')->firstOrFail(), 'web');
    $this->assertGuest('platform');
    $this->assertGuest('customer');
    $handoff = $this->get(route('dashboard'));
    expect($handoff->headers->get('Location'))->toStartWith($store->vendor_url.'/session/');
    $this->get($handoff->headers->get('Location'))->assertRedirect(route('vendor.dashboard', $store));
    $this->get(route('vendor.dashboard', $store))->assertInertia(fn (Assert $page) => $page->component('Vendor/Dashboard'));
    $this->get(route('vendor.team', $store))->assertOk();
    $this->get(route('vendor.dashboard', $otherStore))->assertNotFound();
    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
});

it('authenticates the customer only in the assigned store and denies management panels', function () {
    $this->seed(DefaultUsersSeeder::class);
    $store = Store::where('slug', 'default-store')->firstOrFail();
    $store->update(['status' => 'published']);
    $otherStore = Store::factory()->create(['status' => 'published']);

    $this->post(route('customer.login.store', $store->slug), ['email' => 'customer@example.com', 'password' => DefaultUsersSeeder::LOCAL_PASSWORD, 'register' => false])->assertSessionHasNoErrors()->assertRedirect(route('customer.account', $store->slug));

    $this->assertAuthenticatedAs(Customer::firstOrFail(), 'customer');
    $this->assertGuest('web');
    $this->assertGuest('platform');
    $this->get(route('customer.account', $store->slug))->assertInertia(fn (Assert $page) => $page->component('Customer/Account'));
    $this->get(route('customer.account', $otherStore->slug))->assertForbidden();
    $this->get(route('vendor.dashboard', $store))->assertRedirect(route('vendor.login', $store));
    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
});

it('rejects credentials presented to the wrong identity guard', function () {
    $this->seed(DefaultUsersSeeder::class);
    $store = Store::where('slug', 'default-store')->firstOrFail();
    $store->update(['status' => 'published']);

    $this->post(route('admin.login.store'), ['email' => 'vendor@example.com', 'password' => DefaultUsersSeeder::LOCAL_PASSWORD])->assertSessionHasErrors('email');
    $this->post(route('login'), ['email' => 'customer@example.com', 'password' => DefaultUsersSeeder::LOCAL_PASSWORD])->assertSessionHasErrors('email');
    $this->post(route('customer.login.store', $store->slug), ['email' => 'admin@example.com', 'password' => DefaultUsersSeeder::LOCAL_PASSWORD, 'register' => false])->assertSessionHasErrors('email');

    $this->assertGuest('platform');
    $this->assertGuest('web');
    $this->assertGuest('customer');
});

it('uses a configured password for newly created accounts', function () {
    config(['seeding.default_users_password' => 'ConfiguredSecret123!']);

    $this->seed(DefaultUsersSeeder::class);

    $this->post(route('admin.login.store'), ['email' => 'admin@example.com', 'password' => 'ConfiguredSecret123!'])->assertSessionHasNoErrors()->assertRedirect(route('admin.dashboard'));
});

it('requires a private password outside local and testing without creating partial accounts', function () {
    $previousEnvironment = app()->environment();
    app()->instance('env', 'production');

    try {
        expect(fn () => app(DefaultUsersSeeder::class)->run())->toThrow(RuntimeException::class, 'Set DEFAULT_USERS_PASSWORD');
        $this->assertDatabaseCount('platform_admins', 0);
        $this->assertDatabaseCount('users', 0);
        config(['seeding.default_users_password' => DefaultUsersSeeder::LOCAL_PASSWORD]);
        expect(fn () => app(DefaultUsersSeeder::class)->run())->toThrow(RuntimeException::class, 'Use a private DEFAULT_USERS_PASSWORD');
    } finally {
        app()->instance('env', $previousEnvironment);
    }
});
