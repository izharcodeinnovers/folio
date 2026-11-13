<?php

use App\Models\Customer;
use App\Models\PlatformAdmin;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

it('ends store and central vendor sessions before requiring a fresh dashboard login', function () {
    $fixture = commerceFixture();
    $user = $fixture['user'];
    $store = $fixture['store'];
    $handoff = $this->actingAs($user, 'web')->get(route('dashboard'))->headers->get('Location');
    $this->assertDatabaseCount('vendor_login_tokens', 1);

    $response = $this->withHeader('X-Inertia', 'true')->post(route('vendor.logout', $store))->assertStatus(409);
    $callback = $response->headers->get('X-Inertia-Location');
    $this->assertGuest('web');
    $this->assertDatabaseCount('vendor_login_tokens', 0);
    $this->flushHeaders();
    $this->get($handoff)->assertForbidden();

    /** The central host has its own session cookie, which survived store logout. */
    $this->actingAs($user, 'web')->get($callback)->assertRedirect(route('login'));
    $this->assertGuest('web');
    $this->get(route('vendor.register'))->assertInertia(fn (Assert $page) => $page
        ->component('Vendor/Register')->where('auth.user', null)->where('existingStore', null));
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('vendor.dashboard', $store))->assertRedirect(route('vendor.login', $store));

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($user, 'web');
    $url = $this->get(route('dashboard'))->headers->get('Location');
    $this->get($url)->assertRedirect(route('vendor.dashboard', $store));
    $this->get(route('vendor.dashboard', $store))->assertOk();
});

it('preserves customer and platform authentication while removing vendor remembered login', function () {
    $fixture = commerceFixture();
    $user = $fixture['user'];
    $customer = Customer::factory()->create(['store_id' => $fixture['store']->id]);
    $admin = PlatformAdmin::create(['name' => 'Administrator', 'email' => 'logout-admin@example.test', 'password' => 'SecretPassword123!', 'role' => 'admin', 'active' => true]);
    $this->actingAs($customer, 'customer')->actingAs($admin, 'platform')->actingAs($user, 'web');
    Auth::guard('web')->login($user, true);
    $rememberToken = $user->fresh()->remember_token;
    $recaller = Auth::guard('web')->getRecallerName();

    $response = $this->withCookie($recaller, $user->id.'|'.$rememberToken.'|'.$user->password)
        ->post(route('vendor.logout', $fixture['store']))->assertRedirect();
    $response->assertCookieExpired($recaller);
    $callback = $response->headers->get('Location');
    $this->assertGuest('web');
    $this->assertAuthenticatedAs($customer, 'customer');
    $this->assertAuthenticatedAs($admin, 'platform');
    expect($user->fresh()->remember_token)->not->toBe($rememberToken);

    Auth::guard('web')->login($user, true);
    $rememberToken = $user->fresh()->remember_token;
    $this->withCookie($recaller, $user->id.'|'.$rememberToken.'|'.$user->password)
        ->get($callback)->assertRedirect(route('login'))->assertCookieExpired($recaller);
    $this->assertGuest('web');
    $this->assertAuthenticatedAs($admin, 'platform');
    $this->assertAuthenticatedAs($customer, 'customer');
    expect($user->fresh()->remember_token)->not->toBe($rememberToken);
});

it('rejects altered expired and reused logout callbacks without clearing a fresh login', function (string $variant) {
    $fixture = commerceFixture();
    $callback = $this->actingAs($fixture['user'], 'web')->post(route('vendor.logout', $fixture['store']))->headers->get('Location');
    $this->actingAs($fixture['user'], 'web');

    if ($variant === 'altered') {
        $callback .= '&unexpected=1';
    } elseif ($variant === 'expired') {
        $this->travel(6)->minutes();
    } else {
        $this->get($callback)->assertRedirect(route('login'));
        $this->actingAs($fixture['user'], 'web');
    }

    $this->get($callback)->assertForbidden();
    $this->assertAuthenticatedAs($fixture['user'], 'web');
})->with(['altered', 'expired', 'reused']);

it('does not clear a different central vendor session', function () {
    $fixture = commerceFixture();
    $other = commerceFixture();
    $callback = $this->actingAs($fixture['user'], 'web')->post(route('vendor.logout', $fixture['store']))->headers->get('Location');

    $this->actingAs($other['user'], 'web')->get($callback)->assertForbidden();
    $this->assertAuthenticatedAs($other['user'], 'web');
    $this->actingAs($fixture['user'], 'web')->get($callback)->assertRedirect(route('login'));
    $this->assertGuest('web');
});

it('completes logout when the central session is already absent', function () {
    $fixture = commerceFixture();
    $callback = $this->actingAs($fixture['user'], 'web')->post(route('vendor.logout', $fixture['store']))->headers->get('Location');

    $this->get($callback)->assertRedirect(route('login'));
    $this->assertGuest('web');
    $this->get($callback)->assertForbidden();
});

it('requires authentication to initiate store logout', function () {
    $fixture = commerceFixture();

    $this->post(route('vendor.logout', $fixture['store']))->assertRedirect(route('vendor.login', $fixture['store']));
});
