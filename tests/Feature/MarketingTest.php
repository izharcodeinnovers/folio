<?php

use App\Models\Campaign;
use App\Models\NewsletterSubscriber;
use App\Services\CampaignService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

it('queues opted-in campaign recipients once and suppresses later unsubscribes', function () {
    Mail::fake();
    $f = commerceFixture();
    $subscriber = NewsletterSubscriber::create(['store_id' => $f['store']->id, 'email' => 'reader@example.test', 'status' => 'subscribed', 'consent_version' => 'v1', 'consented_at' => now(), 'unsubscribe_hash' => hash('sha256', 'subscriber-proof')]);
    $campaign = Campaign::create(['store_id' => $f['store']->id, 'name' => 'New collection', 'subject' => 'A new collection', 'body' => 'Meet our new collection.']);
    app(CampaignService::class)->queue($campaign);
    app(CampaignService::class)->queue($campaign);
    $this->assertDatabaseCount('notification_deliveries', 1);
    $subscriber->update(['status' => 'unsubscribed']);
    $this->artisan('commerce:maintain')->assertSuccessful();
    $this->assertDatabaseHas('notification_deliveries', ['campaign_id' => $campaign->id, 'status' => 'suppressed']);
    Mail::assertNothingOutgoing();
});

it('requires a signed link and a POST confirmation to unsubscribe', function () {
    $f = commerceFixture();
    $subscriber = NewsletterSubscriber::create(['store_id' => $f['store']->id, 'email' => 'reader@example.test', 'status' => 'subscribed', 'consent_version' => 'v1', 'consented_at' => now(), 'unsubscribe_hash' => hash('sha256', 'proof')]);
    $url = URL::signedRoute('shop.unsubscribe', ['store' => $f['store']->slug, 'subscriber' => $subscriber->id]);
    $this->get($url)->assertOk();
    expect($subscriber->fresh()->status)->toBe('subscribed');
    $this->post(route('shop.unsubscribe', [$f['store']->slug, $subscriber]))->assertForbidden();
    $this->post($url)->assertSessionHasNoErrors();
    expect($subscriber->fresh()->status)->toBe('unsubscribed');
});

it('does not allow sent campaign content or delivery history to be rewritten', function () {
    $f = commerceFixture();
    $campaign = Campaign::create(['store_id' => $f['store']->id, 'name' => 'Campaign', 'subject' => 'Original subject', 'body' => 'Original message content', 'status' => 'queued']);
    $this->actingAs($f['user'])->patch(route('vendor.marketing.update', [$f['store'], $campaign]), ['name' => 'Changed', 'subject' => 'Changed', 'body' => 'Changed content message'])->assertSessionHasErrors('campaign');
    $this->delete(route('vendor.marketing.destroy', [$f['store'], $campaign]))->assertSessionHasErrors('campaign');
    $this->assertDatabaseHas('campaigns', ['id' => $campaign->id, 'subject' => 'Original subject']);
});
