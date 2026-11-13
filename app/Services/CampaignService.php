<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\NewsletterSubscriber;
use App\Models\NotificationDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class CampaignService
{
    public function queue(Campaign $campaign): void
    {
        DB::transaction(function () use ($campaign) {
            $campaign = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            if (! app(StoreFeatures::class)->enabled($campaign->store, 'marketing')) {
                return;
            }
            if ($campaign->status === 'queued') {
                return;
            }
            if (! in_array($campaign->status, ['draft', 'scheduled'], true)) {
                throw ValidationException::withMessages(['campaign' => 'Only a draft or scheduled campaign can be queued.']);
            }
            NewsletterSubscriber::where('store_id', $campaign->store_id)->where('status', 'subscribed')->orderBy('id')->chunkById(200, function ($subscribers) use ($campaign) {
                foreach ($subscribers as $subscriber) {
                    $url = URL::signedRoute('shop.unsubscribe', ['store' => $campaign->store->slug, 'subscriber' => $subscriber->id]);
                    NotificationDelivery::firstOrCreate(['event_key' => 'campaign:'.$campaign->id.':subscriber:'.$subscriber->id], ['store_id' => $campaign->store_id, 'campaign_id' => $campaign->id, 'newsletter_subscriber_id' => $subscriber->id, 'recipient' => $subscriber->email, 'subject' => $campaign->subject, 'body' => $campaign->body."\n\n".$campaign->store->name."\nUnsubscribe: ".$url]);
                }
            });
            $campaign->update(['status' => 'queued', 'queued_at' => now()]);
        }, 3);
    }
}
