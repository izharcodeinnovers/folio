<?php

use App\Models\BillingInvoice;
use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\Store;
use App\Models\StoreType;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\Theme;
use App\Models\User;
use App\Services\AccessService;
use App\Services\AssignDefaultStoreTheme;
use App\Services\StoreFeatures;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\ThemeSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function onboardingPayload(array $overrides = []): array
{
    return array_replace(['name' => 'New Vendor', 'email' => 'onboarding@example.test', 'password' => 'abcdef', 'password_confirmation' => 'abcdef', 'store_name' => 'New Shop', 'slug' => 'new-shop', 'store_type_id' => StoreType::where('slug', 'fashion')->value('id')], $overrides);
}

it('publishes the chosen theme and grants Basic without an invoice through either registration endpoint', function (string $uri) {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    Notification::fake();
    $uri = $uri === '/register' ? route('register') : route('vendor.register.store');
    $theme = Theme::whereHas('family', fn ($query) => $query->where('slug', 'commerce'))->firstOrFail();
    $this->post($uri, onboardingPayload(['theme_id' => $theme->id]))->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
    $store = Store::where('slug', 'new-shop')->firstOrFail();
    $subscription = $store->tenant->subscriptions()->sole();
    expect($store->status)->toBe('published')->and($store->theme)->toBe('commerce');
    expect($subscription->status)->toBe('trialing')->and($subscription->terms['tier'])->toBe('basic')->and($subscription->terms['amount_minor'])->toBe(1900);
    expect($subscription->terms['onboarding_trial'])->toBeTrue();
    expect(app(StoreFeatures::class)->enabled($store, 'catalog'))->toBeTrue();
    expect(app(StoreFeatures::class)->enabled($store, 'api'))->toBeFalse();
    $published = $store->storefrontState->publishedConfiguration;
    expect($published->installation->theme_id)->toBe($theme->id)->and($published->state)->toBe('sealed');
    expect($published->installation->draftConfiguration->state)->toBe('draft');
    $this->assertDatabaseCount('billing_invoices', 0);
    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('store_themes', 1);
    $this->assertDatabaseCount('theme_publications', 1);
    $this->actingAsGuest('web')->get(route('shop.home', $store))->assertOk();
    $this->post($uri, onboardingPayload(['theme_id' => $theme->id]))->assertRedirect();
    $this->assertDatabaseCount('subscriptions', 1);
})->with(['/register', '/vendor/register']);

it('uses the configured default when a legacy submission omits its theme', function () {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    Notification::fake();
    $payload = onboardingPayload();
    $themeId = DB::table('store_type_theme_defaults')->where('store_type_id', $payload['store_type_id'])->value('theme_id');
    $this->post(route('vendor.register.store'), $payload)->assertSessionHasNoErrors();
    expect(Store::where('slug', 'new-shop')->sole()->storefrontState->publishedConfiguration->installation->theme_id)->toBe($themeId);
});

it('ends the free calendar month without overflowing month end', function (string $start, string $end) {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    Notification::fake();
    $this->travelTo(new DateTimeImmutable($start));
    $this->post(route('vendor.register.store'), onboardingPayload())->assertSessionHasNoErrors();
    $subscription = Subscription::sole();
    expect($subscription->period_start->format('Y-m-d H:i:s'))->toBe($start);
    expect($subscription->period_end->format('Y-m-d H:i:s'))->toBe($end);
    $store = Store::where('slug', 'new-shop')->sole();
    $this->travelTo(new DateTimeImmutable($end));
    expect(app(StoreFeatures::class)->enabled($store, 'orders'))->toBeFalse();
    $store->owner->forceFill(['email_verified_at' => now()])->save();
    $this->actingAs($store->owner->fresh(), 'web')->get(route('vendor.billing', $store))->assertOk();
    $plan = Plan::where('tier', 'basic')->where('interval', 'month')->sole();
    $this->post(route('vendor.billing.subscribe', $store), ['plan_id' => $plan->id, 'trial' => true])->assertSessionHasErrors('trial');
    $this->post(route('vendor.billing.subscribe', $store), ['plan_id' => $plan->id, 'trial' => false])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('subscriptions', ['tenant_id' => $store->tenant_id, 'status' => 'incomplete']);
    $this->assertDatabaseCount('billing_invoices', 1);
    $admin = PlatformAdmin::create(['name' => 'Admin', 'email' => 'onboarding-admin@example.test', 'password' => 'secret123', 'role' => 'admin', 'active' => true]);
    $invoice = BillingInvoice::sole();
    $this->actingAs($admin, 'platform')->post(route('admin.billing.approve', $invoice), ['reference' => 'ONBOARDING-RENEWAL'])->assertSessionHasNoErrors();
    expect($invoice->fresh()->status)->toBe('paid');
    expect(app(StoreFeatures::class)->enabled($store, 'orders'))->toBeTrue();
})->with([
    ['2026-01-31 10:00:00', '2026-02-28 10:00:00'],
    ['2028-01-31 10:00:00', '2028-02-29 10:00:00'],
]);

it('rejects unavailable incompatible and invalid theme selections without partial accounts', function (string $condition) {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    $theme = Theme::whereHas('family', fn ($query) => $query->where('slug', 'fashion'))->firstOrFail();
    if ($condition === 'unavailable') {
        $theme->update(['status' => 'archived']);
    } elseif ($condition === 'family') {
        $theme->family->update(['is_available' => false]);
    } elseif ($condition === 'renderer') {
        $theme->update(['renderer_key' => 'untrusted']);
    } elseif ($condition === 'incompatible') {
        $theme->storeTypes()->detach();
    }
    $themeId = $condition === 'missing' ? 999999 : ($condition === 'malformed' ? 'tampered' : $theme->id);
    $this->post(route('vendor.register.store'), onboardingPayload(['theme_id' => $themeId]))->assertSessionHasErrors('theme_id');
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('stores', 0);
    $this->assertDatabaseCount('subscriptions', 0);
})->with(['unavailable', 'family', 'renderer', 'incompatible', 'missing', 'malformed']);

it('does not silently substitute a missing default or unavailable Basic offer', function (string $condition) {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    if ($condition === 'default') {
        DB::table('store_type_theme_defaults')->where('store_type_id', onboardingPayload()['store_type_id'])->delete();
    } else {
        Plan::where('tier', 'basic')->where('interval', 'month')->update(['active' => false]);
    }
    $this->post(route('vendor.register.store'), onboardingPayload())->assertSessionHasErrors($condition === 'default' ? 'theme_id' : 'subscription');
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('tenants', 0);
    $this->assertDatabaseCount('stores', 0);
})->with(['default', 'plan']);

it('rolls back registration when initial theme publication fails', function () {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    $this->mock(AssignDefaultStoreTheme::class)->shouldReceive('handle')->once()->andThrow(ValidationException::withMessages(['theme_id' => 'Publication failed.']));
    $this->post(route('vendor.register.store'), onboardingPayload())->assertSessionHasErrors(['theme_id' => 'Publication failed.']);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('tenants', 0);
    $this->assertDatabaseCount('stores', 0);
    $this->assertDatabaseCount('subscriptions', 0);
    $this->assertDatabaseCount('theme_publications', 0);
});

it('offers compatible public themes and carries an explicit selection into registration', function () {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    $theme = Theme::whereHas('family', fn ($query) => $query->where('slug', 'fashion'))->firstOrFail();
    $this->get(route('vendor.register', ['theme_id' => $theme->id]))->assertInertia(fn (Assert $page) => $page
        ->where('selectedThemeId', $theme->id)->where('introductoryPlan.amount_minor', 1900)
        ->where('themes', fn ($themes) => collect($themes)->contains('id', $theme->id)));
    $theme->family->update(['is_available' => false]);
    $this->get(route('vendor.register', ['theme_id' => $theme->id]))->assertInertia(fn (Assert $page) => $page
        ->where('selectedThemeId', null)->where('themes', fn ($themes) => ! collect($themes)->contains('id', $theme->id)));
});

it('grants an existing account its first store offer at the configured Basic price', function () {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    Notification::fake();
    $user = User::factory()->create();
    Plan::where('tier', 'basic')->where('interval', 'month')->update(['amount_minor' => 2300]);
    $this->actingAs($user, 'web')->post(route('vendor.register.store'), onboardingPayload())->assertSessionHasNoErrors();
    expect($user->store->tenant->subscriptions()->sole()->terms['amount_minor'])->toBe(2300);
    $this->assertDatabaseCount('users', 1);
});

it('does not grant a second free month to an organization with subscription history', function () {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    $user = User::factory()->create();
    $tenant = Tenant::factory()->create(['owner_user_id' => $user->id]);
    $plan = Plan::where('tier', 'basic')->where('interval', 'month')->sole();
    Subscription::create(['tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'status' => 'expired', 'terms' => $plan->toArray(), 'period_start' => now()->subMonths(2), 'period_end' => now()->subMonth()]);
    $this->actingAs($user, 'web')->post(route('vendor.register.store'), onboardingPayload())->assertSessionHasErrors('subscription');
    $this->assertDatabaseCount('stores', 0);
    $this->assertDatabaseCount('subscriptions', 1);
});

it('rolls back the published theme and free subscription when final onboarding fails', function () {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    $this->mock(AccessService::class)->shouldReceive('audit')->once()->andThrow(ValidationException::withMessages(['subscription' => 'Onboarding failed.']));
    $this->post(route('vendor.register.store'), onboardingPayload())->assertSessionHasErrors(['subscription' => 'Onboarding failed.']);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('stores', 0);
    $this->assertDatabaseCount('subscriptions', 0);
    $this->assertDatabaseCount('theme_publications', 0);
});
