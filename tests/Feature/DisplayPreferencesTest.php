<?php

use App\Models\Customer;
use App\Models\PlatformAdmin;
use App\Models\PlatformSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withoutVite());

function displaySettings(): PlatformSetting
{
    return PlatformSetting::updateOrCreate(['id' => 1], ['brand_name' => 'Commerce', 'support_email' => 'help@example.test', 'vendor_registration_enabled' => true, 'notifications_enabled' => true, 'exchange_rates' => ['USD' => '1', 'EUR' => '0.9', 'JPY' => '150', 'KWD' => '0.3']]);
}

function displayAdmin(): PlatformAdmin
{
    return PlatformAdmin::create(['name' => 'Admin', 'email' => 'display-admin@example.test', 'password' => 'StrongPassword123!', 'role' => 'admin', 'active' => true]);
}

it('defaults guests to English USD and exposes only configured display currencies', function () {
    $this->get(route('plans'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('display.language', 'en')->where('display.currency', 'USD')
        ->where('display.direction', 'ltr')->where('display.rates', ['USD' => '1']));
});

it('saves guest preferences in host-only cookies and renders translated RTL pages', function () {
    displaySettings();
    $response = $this->patchJson(route('preferences.update'), ['language' => 'ar', 'currency' => 'EUR']);
    $response->assertOk()->assertCookie('display_language', 'ar')->assertCookie('display_currency', 'EUR');
    foreach ($response->headers->getCookies() as $cookie) {
        expect($cookie->getDomain())->toBeNull();
    }
    $this->withCookies(['display_language' => 'ar', 'display_currency' => 'EUR'])->get(route('plans'))
        ->assertOk()->assertSee('dir="rtl"', false)->assertInertia(fn (Assert $page) => $page
        ->where('display.language', 'ar')->where('display.currency', 'EUR')->where('display.translations.Monthly', 'شهري'));
});

it('persists account preferences and prioritizes them over browser choices without changing prices', function () {
    displaySettings();
    $f = commerceFixture();
    $before = $f['variant']->price_minor;
    $this->actingAs($f['user'])->patchJson($f['store']->vendor_url.'/preferences', ['language' => 'he', 'currency' => 'EUR'])->assertOk();
    expect($f['user']->fresh()->preferred_language)->toBe('he');
    expect($f['variant']->fresh()->price_minor)->toBe($before);
    $this->withCookies(['display_language' => 'ar', 'display_currency' => 'EUR'])->get(route('vendor.dashboard', $f['store']->slug))
        ->assertInertia(fn (Assert $page) => $page->where('display.language', 'he')->where('display.currency', 'EUR')->where('display.direction', 'rtl'));
});

it('updates only the route identity when Admin vendor and customer sessions coexist', function () {
    $f = commerceFixture();
    $admin = displayAdmin();
    $customer = Customer::factory()->create(['store_id' => $f['store']->id]);
    $this->actingAs($admin, 'platform')->actingAs($f['user'], 'web')->actingAs($customer, 'customer');
    $this->patchJson(route('admin.preferences.update'), ['language' => 'ar', 'currency' => 'USD'])->assertOk();
    expect($admin->fresh()->preferred_language)->toBe('ar');
    expect($f['user']->fresh()->preferred_language)->toBeNull();
    expect($customer->fresh()->preferred_language)->toBeNull();
    $this->patchJson($f['store']->storefront_url.'/preferences', ['language' => 'he', 'currency' => 'USD'])->assertOk();
    expect($customer->fresh()->preferred_language)->toBe('he');
    expect($f['user']->fresh()->preferred_language)->toBeNull();
});

it('does not change a customer account through another store host', function () {
    $a = commerceFixture();
    $b = commerceFixture();
    $customer = Customer::factory()->create(['store_id' => $a['store']->id]);
    $this->actingAs($customer, 'customer')->patchJson($b['store']->storefront_url.'/preferences', ['language' => 'he', 'currency' => 'USD'])->assertOk();
    expect($customer->fresh()->preferred_language)->toBeNull();
});

it('rejects invalid languages and unconfigured currencies without changing preferences', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->patchJson(route('preferences.update'), ['language' => 'xx', 'currency' => 'EUR'])
        ->assertUnprocessable()->assertJsonValidationErrors(['language', 'currency']);
    expect($user->fresh()->preferred_language)->toBeNull();
});

it('falls back to USD when a saved currency is disabled without rewriting the preference', function () {
    $user = User::factory()->create();
    $user->forceFill(['preferred_currency' => 'EUR', 'preferred_language' => 'he'])->save();
    $this->actingAs($user)->get(route('plans'))->assertInertia(fn (Assert $page) => $page
        ->where('display.currency', 'USD')->where('display.language', 'he'));
    expect($user->fresh()->preferred_currency)->toBe('EUR');
});

it('lets only Admin configure valid rates and records the change', function () {
    $settings = displaySettings();
    $data = $settings->only(['brand_name', 'support_email', 'vendor_registration_enabled', 'notifications_enabled']);
    $this->actingAs(displayAdmin(), 'platform')->patch(route('admin.settings.update'), [...$data, 'exchange_rates' => ['USD' => '1', 'EUR' => '0.95']])->assertSessionHasNoErrors()->assertSessionHas('success', 'Platform settings saved.');
    expect($settings->fresh()->exchange_rates['EUR'] ?? null)->toBe('0.95');
    expect($settings->fresh()->exchange_rates)->toEqual(['USD' => '1', 'EUR' => '0.95']);
    expect($settings->fresh()->exchange_rates_updated_at)->not->toBeNull();
    $this->assertDatabaseHas('audit_logs', ['action' => 'admin.settings_updated']);
    $this->patch(route('admin.settings.update'), [...$data, 'exchange_rates' => ['USD' => '2', 'EUR' => '-1', 'XXX' => '4']])->assertSessionHasErrors(['exchange_rates', 'exchange_rates.USD', 'exchange_rates.EUR']);
    expect($settings->fresh()->exchange_rates)->toEqual(['USD' => '1', 'EUR' => '0.95']);
});

it('rejects vendor access to platform exchange rate settings', function () {
    displaySettings();
    $this->actingAs(User::factory()->create())->patch(route('admin.settings.update'), ['exchange_rates' => ['USD' => '1', 'EUR' => '2']])->assertRedirect(route('admin.login'));
    expect(PlatformSetting::current()->exchange_rates['EUR'] ?? null)->toBe('0.9');
});
