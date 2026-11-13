<?php

use App\Models\Campaign;
use App\Models\Invitation;
use App\Models\NewsletterSubscriber;
use App\Models\NotificationDelivery;
use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CampaignService;
use App\Services\CommerceService;
use App\Services\EntitlementService;
use App\Services\StoreFeatures;
use App\Services\StoreUrl;
use App\Services\SubscriptionBillingService;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withoutVite());

function tierAdmin(): PlatformAdmin
{
    return PlatformAdmin::create(['name' => 'Admin', 'email' => 'tier-admin@example.test', 'password' => 'SecretPassword123!', 'role' => 'admin', 'active' => true]);
}

function tierFixture(string $tier = 'basic', string $interval = 'month'): array
{
    $fixture = commerceFixture();
    (new SubscriptionPlanSeeder)->run();
    $plan = Plan::where('tier', $tier)->where('interval', $interval)->firstOrFail();
    $subscription = $fixture['store']->tenant->subscriptions()->firstOrFail();
    $subscription->update(['plan_id' => $plan->id, 'terms' => $plan->toArray()]);
    $fixture['store']->storeType->update(['features' => array_fill_keys(StoreFeatures::MODULES, true)]);

    return [...$fixture, 'plan' => $plan, 'subscription' => $subscription];
}

function tierPayload(Plan $plan): array
{
    return ['monthly_amount_minor' => 2500, 'yearly_amount_minor' => 25000, 'trial_days' => 14,
        'product_limit' => 150, 'order_limit' => 1500, 'staff_limit' => 1, 'active' => true,
        'features' => $plan->features];
}

it('sets up six offers and archives legacy offers without changing purchased terms or overwriting Admin edits', function () {
    $fixture = commerceFixture();
    $subscription = $fixture['store']->tenant->subscriptions()->firstOrFail();
    $snapshot = $subscription->terms;
    $this->seed(SubscriptionPlanSeeder::class);
    expect(Plan::where('active', true)->count())->toBe(6);
    expect($fixture['plan']->fresh()->active)->toBeFalse();
    expect($subscription->fresh()->terms)->toEqual($snapshot);
    expect(Plan::where('tier', 'basic')->where('interval', 'year')->value('amount_minor'))->toBe(19000);
    expect(Plan::where('tier', 'standard')->where('interval', 'month')->value('amount_minor'))->toBe(4900);
    expect(Plan::where('tier', 'premium')->where('interval', 'year')->value('amount_minor'))->toBe(99000);
    $basic = Plan::where('tier', 'basic')->where('interval', 'month')->firstOrFail();
    $basic->update(['amount_minor' => 2200, 'active' => false]);
    $this->seed(SubscriptionPlanSeeder::class);
    expect(Plan::whereNotNull('tier')->count())->toBe(6);
    expect($basic->fresh()->amount_minor)->toBe(2200);
    expect($basic->fresh()->active)->toBeFalse();
    $this->get(route('plans'))->assertOk()->assertInertia(fn (Assert $page) => $page->has('plans', 5));
});

it('updates both billing intervals through Admin with a complete feature map and preserves subscription snapshots', function () {
    $f = tierFixture();
    $snapshot = $f['subscription']->terms;
    $data = tierPayload($f['plan']);
    $data['features']['reports'] = true;
    $this->actingAs(tierAdmin(), 'platform')->get(route('admin.plans.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Plans')->has('tiers.basic', 2));
    $this->patch(route('admin.plans.update', 'basic'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $month = $f['plan']->fresh();
    $year = Plan::where('tier', 'basic')->where('interval', 'year')->firstOrFail();
    expect($month->amount_minor)->toBe(2500);
    expect($year->amount_minor)->toBe(25000);
    expect($month->version)->toBe(2);
    expect($year->version)->toBe(2);
    expect($month->features['reports'])->toBeTrue();
    expect($year->features)->toEqual($month->features);
    expect($year->entitlements)->toEqual($month->entitlements);
    expect($f['subscription']->fresh()->terms)->toEqual($snapshot);
    $this->assertDatabaseHas('audit_logs', ['action' => 'platform.plan_tier.saved', 'subject' => 'basic']);
    $this->patch(route('admin.plans.update', 'basic'), $data)->assertSessionHasNoErrors();
    expect($month->fresh()->version)->toBe(2);
    $this->patch(route('admin.resources.update', ['plans', $month->id]), $data)->assertForbidden();
});

it('rejects invalid tier configuration without updating either offer', function () {
    $f = tierFixture();
    $data = tierPayload($f['plan']);
    $data['monthly_amount_minor'] = -1;
    $data['yearly_amount_minor'] = 1.5;
    $data['staff_limit'] = 0;
    $data['features']['unknown'] = true;
    unset($data['features']['catalog']);
    $this->actingAs(tierAdmin(), 'platform')->patch(route('admin.plans.update', 'basic'), $data)
        ->assertSessionHasErrors(['monthly_amount_minor', 'yearly_amount_minor', 'staff_limit', 'features', 'features.catalog']);
    expect($f['plan']->fresh()->amount_minor)->toBe(1900);
    expect(Plan::where('tier', 'basic')->where('interval', 'year')->value('amount_minor'))->toBe(19000);
});

it('prevents vendors from changing subscription offers', function () {
    $f = tierFixture();
    $this->actingAs($f['user'])->patch(route('admin.plans.update', 'basic'), tierPayload($f['plan']))->assertRedirect(route('admin.login'));
    expect($f['plan']->fresh()->amount_minor)->toBe(1900);
});

it('grants exactly the tier modules for both intervals', function (string $tier, array $modules, string $interval) {
    $f = tierFixture($tier, $interval);
    $enabled = array_keys(array_filter(app(StoreFeatures::class)->all($f['store'])));
    expect($enabled)->toEqualCanonicalizing($modules);
})->with([
    ['basic', ['catalog', 'inventory', 'orders', 'customers', 'shipping', 'taxes']],
    ['standard', ['catalog', 'inventory', 'orders', 'customers', 'shipping', 'taxes', 'marketing', 'content', 'reports']],
    ['premium', ['catalog', 'inventory', 'orders', 'customers', 'shipping', 'taxes', 'marketing', 'content', 'reports', 'api', 'team']],
])->with(['month', 'year']);

it('blocks direct vendor and API access to features excluded from Basic', function () {
    $f = tierFixture();
    $this->actingAs($f['user'])->get(route('vendor.products.index', $f['store']->slug))->assertOk();
    foreach (['vendor.reports', 'vendor.marketing', 'vendor.team', 'vendor.api-tokens'] as $name) {
        $this->get(route($name, $f['store']->slug))->assertForbidden();
    }
    $this->post(route('vendor.team.invite', $f['store']->slug), ['email' => 'staff@example.test', 'role' => 'warehouse'])->assertForbidden();
    $this->assertDatabaseCount('invitations', 0);
    $token = $f['user']->createToken('existing', ['store:'.$f['store']->id.':products.read']);
    $this->withToken($token->plainTextToken)->getJson(app(StoreUrl::class)->central('api/v1/stores/'.$f['store']->id.'/products'))->assertForbidden();
});

it('requires both Premium API entitlement and store type permission for existing tokens', function () {
    $f = tierFixture('premium');
    $token = $f['user']->createToken('existing', ['store:'.$f['store']->id.':products.read']);
    $this->withToken($token->plainTextToken)->getJson(app(StoreUrl::class)->central('api/v1/stores/'.$f['store']->id.'/products'))->assertOk();
    $f['store']->storeType->update(['features' => array_replace($f['store']->storeType->features, ['api' => false])]);
    $this->getJson(app(StoreUrl::class)->central('api/v1/stores/'.$f['store']->id.'/products'))->assertForbidden();
});

it('does not unlock modules for expired unpaid or future subscriptions and keeps Billing accessible', function (string $status, string $start, string $end) {
    $f = tierFixture('premium');
    $f['subscription']->update(['status' => $status, 'period_start' => now()->modify($start), 'period_end' => now()->modify($end)]);
    $this->actingAs($f['user'])->get(route('vendor.reports', $f['store']->slug))->assertForbidden();
    $this->get(route('vendor.billing', $f['store']->slug))->assertOk();
    expect(array_filter(app(StoreFeatures::class)->all($f['store'])))->toBe([]);
})->with([['expired', '-1 month', '-1 second'], ['incomplete', '-1 day', '+1 month'], ['scheduled', '+1 day', '+1 month']]);

it('keeps legacy feature behavior but fails closed for omitted features on new tiers', function () {
    $f = commerceFixture();
    expect(app(StoreFeatures::class)->enabled($f['store'], 'reports'))->toBeTrue();
    $subscription = $f['store']->tenant->subscriptions()->firstOrFail();
    $subscription->update(['terms' => [...$subscription->terms, 'tier' => 'basic', 'features' => []]]);
    expect(app(StoreFeatures::class)->enabled($f['store'], 'reports'))->toBeFalse();
});

it('reserves the Premium tenth seat including the owner and rejects invitation acceptance after downgrade', function () {
    $f = tierFixture('premium');
    $this->actingAs($f['user']);
    for ($i = 1; $i <= 9; $i++) {
        $this->post(route('vendor.team.invite', $f['store']->slug), ['email' => 'staff'.$i.'@example.test', 'role' => 'warehouse'])->assertSessionHasNoErrors();
    }
    $this->post(route('vendor.team.invite', $f['store']->slug), ['email' => 'staff10@example.test', 'role' => 'warehouse'])->assertSessionHasErrors('subscription');
    $this->assertDatabaseCount('invitations', 9);
    $invitation = Invitation::where('email', 'staff1@example.test')->firstOrFail();
    $invitation->update(['token_hash' => hash('sha256', 'invite-test')]);
    $basic = Plan::where('tier', 'basic')->where('interval', 'month')->firstOrFail();
    $f['subscription']->update(['plan_id' => $basic->id, 'terms' => $basic->toArray()]);
    $staff = User::factory()->create(['email' => $invitation->email]);
    $this->actingAs($staff)->post(route('invitations.store', 'invite-test'))->assertForbidden();
    expect($invitation->fresh()->accepted_at)->toBeNull();
});

it('enforces product and monthly order limits for annual subscriptions without deleting existing data', function (string $feature, int $below, int $limit) {
    $f = tierFixture('basic', 'year');
    app(EntitlementService::class)->check($f['store'], $feature, $below);
    expect(fn () => app(EntitlementService::class)->check($f['store'], $feature, $limit))->toThrow(ValidationException::class);
    expect($f['store']->products()->count())->toBe(1);
})->with([['products', 99, 100], ['orders', 999, 1000]]);

it('snapshots purchased features and enables a paid plan change only at its effective boundary', function () {
    $f = tierFixture();
    $premium = Plan::where('tier', 'premium')->where('interval', 'year')->firstOrFail();
    $currentEnd = $f['subscription']->period_end;
    $change = app(SubscriptionBillingService::class)->requestChange($f['store'], $f['subscription'], 'plan_change', $premium->id, $premium->version);
    expect(app(StoreFeatures::class)->enabled($f['store'], 'api'))->toBeFalse();
    $premium->update(['features' => array_fill_keys(StoreFeatures::MODULES, false)]);
    app(SubscriptionBillingService::class)->approve($change->invoices()->firstOrFail(), 'BANK-123');
    expect($change->fresh()->status)->toBe('scheduled');
    expect(app(StoreFeatures::class)->enabled($f['store'], 'api'))->toBeFalse();
    $this->travelTo($currentEnd->addSecond());
    expect(app(StoreFeatures::class)->enabled($f['store'], 'api'))->toBeTrue();
    expect($change->fresh()->terms['amount_minor'])->toBe(99000);
});

it('starts a first trial with tier features and grants a replacement after payment approval', function () {
    $f = tierFixture();
    $f['subscription']->delete();
    $this->actingAs($f['user'])->post(route('vendor.billing.subscribe', $f['store']->slug), ['plan_id' => $f['plan']->id, 'trial' => true])->assertSessionHasNoErrors();
    $trial = Subscription::where('tenant_id', $f['store']->tenant_id)->firstOrFail();
    expect($trial->status)->toBe('trialing');
    expect($trial->terms['features']['marketing'])->toBeFalse();
    $premium = Plan::where('tier', 'premium')->where('interval', 'month')->firstOrFail();
    $change = app(SubscriptionBillingService::class)->requestChange($f['store'], $trial, 'plan_change', $premium->id, $premium->version);
    expect(app(StoreFeatures::class)->enabled($f['store'], 'api'))->toBeFalse();
    app(SubscriptionBillingService::class)->approve($change->invoices()->firstOrFail(), 'TRIAL-123');
    expect($trial->fresh()->status)->toBe('expired');
    expect($change->fresh()->status)->toBe('active');
    expect(app(StoreFeatures::class)->enabled($f['store'], 'api'))->toBeTrue();
});

it('pauses scheduled and queued marketing when a plan no longer includes marketing', function () {
    Mail::fake();
    $f = tierFixture('standard');
    NewsletterSubscriber::create(['store_id' => $f['store']->id, 'email' => 'news@example.test', 'status' => 'subscribed', 'consent_version' => 'v1', 'consented_at' => now(), 'unsubscribe_hash' => hash('sha256', 'unsubscribe-test')]);
    $campaign = Campaign::create(['store_id' => $f['store']->id, 'name' => 'Campaign', 'subject' => 'News', 'body' => 'Hello', 'status' => 'scheduled', 'scheduled_at' => now()->subMinute()]);
    app(CampaignService::class)->queue($campaign);
    $delivery = NotificationDelivery::where('campaign_id', $campaign->id)->firstOrFail();
    $basic = Plan::where('tier', 'basic')->where('interval', 'month')->firstOrFail();
    $f['subscription']->update(['terms' => $basic->toArray(), 'plan_id' => $basic->id]);
    $campaign->refresh()->update(['status' => 'scheduled']);
    $this->artisan('commerce:maintain')->assertSuccessful();
    expect($campaign->fresh()->status)->toBe('scheduled');
    expect($delivery->fresh()->status)->toBe('pending');
    Mail::assertNothingOutgoing();
});

it('accepts a reserved team seat and revokes staff workspace access after a downgrade', function () {
    $f = tierFixture('premium');
    $staff = User::factory()->create();
    $invitation = Invitation::create(['tenant_id' => $f['store']->tenant_id, 'email' => $staff->email, 'role' => 'warehouse', 'permissions' => ['orders', 'inventory'], 'store_ids' => [$f['store']->id], 'token_hash' => hash('sha256', 'reserved-seat'), 'expires_at' => now()->addDay()]);
    $this->actingAs($staff)->post(route('invitations.store', 'reserved-seat'))->assertSessionHasNoErrors();
    expect($invitation->fresh()->accepted_at)->not->toBeNull();
    $this->get(route('vendor.orders.index', $f['store']->slug))->assertOk();
    $basic = Plan::where('tier', 'basic')->where('interval', 'month')->firstOrFail();
    $f['subscription']->update(['terms' => $basic->toArray(), 'plan_id' => $basic->id]);
    $this->get(route('vendor.orders.index', $f['store']->slug))->assertNotFound();
});

it('allows renewal of an archived legacy offer at its purchased terms', function () {
    $f = commerceFixture();
    $subscription = $f['store']->tenant->subscriptions()->firstOrFail();
    $snapshot = $subscription->terms;
    $this->seed(SubscriptionPlanSeeder::class);
    $renewal = app(SubscriptionBillingService::class)->requestChange($f['store'], $subscription, 'renewal', null, null);
    expect($renewal->terms)->toEqual($snapshot);
    expect($renewal->invoices()->firstOrFail()->amount_minor)->toBe($snapshot['amount_minor']);
});

it('rejects an import that exceeds the subscribed product limit without partially importing rows', function () {
    $f = tierFixture('basic', 'year');
    $terms = $f['subscription']->terms;
    $terms['entitlements']['products'] = 2;
    $f['subscription']->update(['terms' => $terms]);
    $csv = "name,slug,sku,price_minor,weight_grams,stock,description\nFirst,first,FIRST,1000,500,3,Description\nSecond,second,SECOND,1000,500,3,Description\n";
    $this->actingAs($f['user'])->post(route('vendor.catalog.import', $f['store']->slug), [
        'file' => UploadedFile::fake()->createWithContent('catalog.csv', $csv), 'dry_run' => false,
    ])->assertSessionHasErrors('subscription');
    expect($f['store']->products()->count())->toBe(1);
});

it('resets the order quota monthly even when the subscription is billed annually', function () {
    $f = tierFixture('basic', 'year');
    $terms = $f['subscription']->terms;
    $terms['entitlements']['orders'] = 1;
    $f['subscription']->update(['terms' => $terms, 'period_end' => now()->addYear()]);
    [$cart, $quote, $data] = commerceQuote($f);
    app(CommerceService::class)->place($f['store'], $cart, $data, null, 'first-proof');
    [$cart, $quote, $data] = commerceQuote($f);
    expect(fn () => app(CommerceService::class)->place($f['store'], $cart, $data, null, 'second-proof'))->toThrow(ValidationException::class);
    expect($f['store']->orders()->count())->toBe(1);
    $this->travelTo(now()->addMonth()->startOfMonth());
    [$cart, $quote, $data] = commerceQuote($f);
    app(CommerceService::class)->place($f['store'], $cart, $data, null, 'next-month-proof');
    expect($f['store']->orders()->count())->toBe(2);
});
