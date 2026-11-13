<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\NewsletterSubscriber;
use App\Models\Store;
use App\Services\AccessService;
use App\Services\CampaignService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MarketingController extends Controller
{
    public function index(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'marketing', false);

        return Inertia::render('Vendor/Marketing', ['store' => $store, 'campaigns' => Campaign::where('store_id', $store->id)->withCount(['deliveries', 'deliveries as sent_count' => fn ($q) => $q->where('status', 'sent'), 'deliveries as failed_count' => fn ($q) => $q->where('status', 'failed')])->latest()->get(), 'subscribers' => NewsletterSubscriber::where('store_id', $store->id)->latest()->paginate(20, ['id', 'email', 'status', 'consented_at', 'consent_version'])]);
    }

    public function save(Request $request, Store $store, ?Campaign $campaign = null): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'marketing');
        if ($campaign) {
            abort_unless($campaign->store_id === $store->id, 404);
        }
        $data = $request->validate(['name' => 'required|string|max:150', 'subject' => 'required|string|max:200', 'body' => 'required|string|min:10|max:50000', 'scheduled_at' => 'nullable|date|after:now']);
        DB::transaction(function () use ($campaign, $data, $store) {
            if ($campaign) {
                $campaign = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
                if ($campaign->status !== 'draft') {
                    throw ValidationException::withMessages(['campaign' => 'Only drafts can be edited.']);
                }
                $campaign->update($data);
            } else {
                Campaign::create($data + ['store_id' => $store->id]);
            }
            app(AccessService::class)->audit($store, 'campaign.saved', $data['name']);
        });

        return back()->with('success', 'Campaign draft saved.');
    }

    public function launch(Request $request, Store $store, Campaign $campaign): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'marketing');
        abort_unless($campaign->store_id === $store->id, 404);
        $request->validate(['confirmed' => 'accepted']);
        if ($campaign->scheduled_at?->isFuture()) {
            DB::transaction(function () use ($campaign) {
                $campaign = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
                if ($campaign->status !== 'draft') {
                    throw ValidationException::withMessages(['campaign' => 'This campaign is already scheduled or queued.']);
                }
                $campaign->update(['status' => 'scheduled']);
            });
        } else {
            app(CampaignService::class)->queue($campaign);
        }
        app(AccessService::class)->audit($store, 'campaign.launched', (string) $campaign->id);

        return back()->with('success', 'Campaign scheduled for opted-in subscribers.');
    }

    public function destroy(Request $request, Store $store, Campaign $campaign): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'marketing');
        abort_unless($campaign->store_id === $store->id, 404);
        DB::transaction(function () use ($campaign) {
            $campaign = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            if ($campaign->status === 'queued') {
                throw ValidationException::withMessages(['campaign' => 'Queued delivery history cannot be deleted.']);
            }
            $campaign->delete();
        });

        return back()->with('success', 'Campaign removed.');
    }

    public function unsubscribe(Request $request, Store $store, NewsletterSubscriber $subscriber): Response|RedirectResponse
    {
        abort_unless($subscriber->store_id === $store->id, 404);
        if ($request->isMethod('post')) {
            $subscriber->update(['status' => 'unsubscribed']);

            return back()->with('success', 'You have been unsubscribed.');
        }

        return Inertia::render('Storefront/Unsubscribe', ['store' => $store, 'subscribed' => $subscriber->status === 'subscribed', 'action' => $request->fullUrl()]);
    }
}
