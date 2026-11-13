<?php

use App\Models\Customer;
use App\Models\Invitation;
use App\Models\NotificationDelivery;
use App\Models\PlatformAdmin;
use App\Models\PlatformSetting;
use App\Models\StoreType;
use App\Models\User;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\ThemeSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function verificationSettings(bool $enabled): PlatformSetting
{
    $settings = PlatformSetting::find(1) ?? new PlatformSetting;
    $settings->id = 1;
    $settings->fill(['brand_name' => 'Commerce', 'support_email' => 'help@example.test', 'vendor_registration_enabled' => true, 'notifications_enabled' => true, 'email_verification_enabled' => $enabled])->save();

    return $settings;
}

it('lets administrators persist and validate the email verification toggle', function () {
    $admin = PlatformAdmin::create(['name' => 'Admin', 'email' => 'verification-admin@example.test', 'password' => 'StrongPassword123!', 'role' => 'admin', 'active' => true]);
    $settings = verificationSettings(true)->only(['brand_name', 'support_email', 'vendor_registration_enabled', 'notifications_enabled', 'email_verification_enabled']);
    $this->actingAs($admin, 'platform')->patch(route('admin.settings.update'), [...$settings, 'email_verification_enabled' => false])->assertSessionHasNoErrors();
    expect(PlatformSetting::current()->email_verification_enabled)->toBeFalse();
    $this->get(route('admin.settings'))->assertInertia(fn (Assert $page) => $page->where('settings.email_verification_enabled', false));
    $this->patch(route('admin.settings.update'), [...$settings, 'email_verification_enabled' => 'invalid'])->assertSessionHasErrors('email_verification_enabled');
    expect(PlatformSetting::current()->email_verification_enabled)->toBeFalse();
    $this->patch(route('admin.settings.update'), $settings)->assertSessionHasNoErrors();
    expect(PlatformSetting::current()->email_verification_enabled)->toBeTrue();
});

it('does not let vendors change verification policy', function () {
    $this->actingAs(User::factory()->create())->patch(route('admin.settings.update'), ['email_verification_enabled' => false])->assertRedirect(route('admin.login'));
    expect(PlatformSetting::current()->email_verification_enabled)->toBeTrue();
});

it('sends registration mail only when verification is enabled', function (bool $enabled) {
    $this->seed([ThemeSeeder::class, SubscriptionPlanSeeder::class]);
    Notification::fake();
    verificationSettings($enabled);
    $this->post(route('vendor.register.store'), ['name' => 'New Vendor', 'email' => 'new-vendor@example.test', 'password' => 'StrongSecret123!', 'password_confirmation' => 'StrongSecret123!', 'store_name' => 'New Shop', 'slug' => 'new-shop', 'store_type_id' => StoreType::where('slug', 'general-store')->value('id')])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
    $user = User::where('email', 'new-vendor@example.test')->firstOrFail();
    expect($user->email_verified_at)->toBeNull();
    if ($enabled) {
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('vendor.dashboard', $user->store))->assertRedirect(route('verification.notice'));
    } else {
        Notification::assertNothingSent();
        $this->get(route('dashboard'))->assertRedirectContains('/vendor/session/');
        $this->get(route('vendor.dashboard', $user->store))->assertOk();
    }
})->with([true, false]);

it('applies policy changes to existing sessions without marking emails verified', function () {
    $fixture = commerceFixture();
    $fixture['user']->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($fixture['user'])->get(route('vendor.dashboard', $fixture['store']))->assertRedirect(route('verification.notice'));
    verificationSettings(false);
    $this->get(route('vendor.dashboard', $fixture['store']))->assertOk();
    $this->get(route('verification.notice'))->assertRedirect();
    Notification::fake();
    $this->post(route('verification.send'))->assertRedirect();
    Notification::assertNothingSent();
    verificationSettings(true);
    $this->get(route('vendor.dashboard', $fixture['store']))->assertRedirect(route('verification.notice'));
    $this->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');
    Notification::assertSentTo($fixture['user'], VerifyEmail::class);
    expect($fixture['user']->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('allows tenant login without verification only when disabled and retains store authorization', function () {
    $fixture = commerceFixture();
    $fixture['user']->forceFill(['email_verified_at' => null, 'password' => 'VendorPassword123!'])->save();
    $credentials = ['email' => $fixture['user']->email, 'password' => 'VendorPassword123!'];
    $this->post(route('vendor.login.store', $fixture['store']), $credentials)->assertSessionHasErrors('email');
    verificationSettings(false);
    $this->post(route('vendor.login.store', $fixture['store']), $credentials)->assertSessionHasNoErrors()->assertRedirect(route('vendor.dashboard', $fixture['store']));
    $other = commerceFixture();
    $this->get(route('vendor.dashboard', $other['store']))->assertNotFound();
});

it('honors the setting when invited staff register', function (bool $enabled) {
    Notification::fake();
    verificationSettings($enabled);
    $fixture = commerceFixture();
    Invitation::create(['tenant_id' => $fixture['store']->tenant_id, 'email' => 'invited@example.test', 'role' => 'manager', 'permissions' => ['orders'], 'store_ids' => [$fixture['store']->id], 'token_hash' => hash('sha256', 'verification-invite'), 'expires_at' => now()->addDay()]);
    $this->post(route('invitations.join.store', 'verification-invite'), ['name' => 'Invited Staff', 'email' => 'invited@example.test', 'password' => 'InvitedPassword123!', 'password_confirmation' => 'InvitedPassword123!'])->assertSessionHasNoErrors();
    $user = User::where('email', 'invited@example.test')->firstOrFail();
    if ($enabled) {
        Notification::assertSentTo($user, VerifyEmail::class);
    } else {
        Notification::assertNothingSent();
    }
})->with([true, false]);

it('queues store scoped customer registration verification only when enabled', function (bool $enabled) {
    verificationSettings($enabled);
    $fixture = commerceFixture();
    $this->post(route('customer.login.store', $fixture['store']), ['name' => 'Customer', 'email' => 'new-customer@example.test', 'password' => 'CustomerPassword123!', 'register' => true])->assertSessionHasNoErrors()->assertRedirect(route('customer.account', $fixture['store']));
    $customer = Customer::where('email', 'new-customer@example.test')->firstOrFail();
    expect($customer->email_verified_at)->toBeNull();
    $messages = NotificationDelivery::where('recipient', $customer->email)->where('event_key', 'like', 'customer.verify:%')->get();
    expect($messages)->toHaveCount($enabled ? 1 : 0);
    if ($enabled) {
        expect($messages->first()->store_id)->toBe($fixture['store']->id);
        $url = str_replace('Verify your email address: ', '', $messages->first()->body);
        $this->get($url)->assertRedirect(route('customer.account', $fixture['store']));
        expect($customer->fresh()->hasVerifiedEmail())->toBeTrue();
    } else {
        $this->post(route('customer.verification', $fixture['store']))->assertRedirect();
        expect(NotificationDelivery::where('event_key', 'like', 'customer.verify:%')->count())->toBe(0);
    }
})->with([true, false]);
