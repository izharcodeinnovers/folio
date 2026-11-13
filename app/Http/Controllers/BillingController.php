<?php

namespace App\Http\Controllers;

use App\Models\BillingInvoice;
use App\Models\Invitation;
use App\Models\Plan;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\AccessService;
use App\Services\SubscriptionBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function index(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'billing');
        $tenantId = $store->tenant_id;
        $currentSubscription = Subscription::where('tenant_id', $tenantId)->effective()->with('plan')->latest('id')->first();
        $pendingChange = $currentSubscription
            ? Subscription::where('tenant_id', $tenantId)->where('previous_subscription_id', $currentSubscription->id)->whereIn('status', ['incomplete', 'scheduled'])->with('invoices')->latest('id')->first()
            : Subscription::where('tenant_id', $tenantId)->where('status', 'incomplete')->whereNull('previous_subscription_id')->with('invoices')->latest('id')->first();

        return Inertia::render('Vendor/Billing', [
            'store' => $store,
            'plans' => Plan::where('active', true)->orderBy('amount_minor')->get(),
            'subscriptions' => Subscription::where('tenant_id', $tenantId)->with('plan')->latest()->limit(12)->get(),
            'currentSubscription' => $currentSubscription,
            'pendingChange' => $pendingChange,
            'trialEligible' => ! Subscription::where('tenant_id', $tenantId)->exists(),
            'usage' => [
                'products' => $store->products()->count(),
                'orders' => $store->orders()->where('created_at', '>=', now()->startOfMonth())->count(),
                'staff' => $store->tenant->memberships()->where('status', 'active')->count()
                    + Invitation::where('tenant_id', $tenantId)->whereNull('accepted_at')->where('expires_at', '>', now())->count(),
            ],
            'invoices' => BillingInvoice::where('tenant_id', $tenantId)->with('subscription:id,intent,period_start,terms')->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function subscribe(Request $request, Store $store): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'billing');
        $data = $request->validate(['plan_id' => 'required|integer|exists:plans,id', 'trial' => 'required|boolean']);
        DB::transaction(function () use ($store, $data) {
            Tenant::whereKey($store->tenant_id)->lockForUpdate()->firstOrFail();
            $plan = Plan::where('active', true)->findOrFail($data['plan_id']);
            $prior = Subscription::where('tenant_id', $store->tenant_id);
            if ((clone $prior)->effective()->exists()) {
                throw ValidationException::withMessages(['plan_id' => 'Your organization already has an active subscription. Choose Change plan or Renew current plan.']);
            }
            app(SubscriptionBillingService::class)->ensureNoPendingChange($store->tenant_id);
            $trial = $data['trial'] && $plan->trial_days > 0 && ! (clone $prior)->exists();
            if ($data['trial'] && ! $trial) {
                throw ValidationException::withMessages(['trial' => 'Your organization is not eligible for this trial.']);
            }
            $terms = $plan->toArray();
            $terms['entitlements']['stores'] = 1;
            $subscription = Subscription::create(['tenant_id' => $store->tenant_id, 'plan_id' => $plan->id, 'intent' => 'purchase', 'status' => $trial ? 'trialing' : 'incomplete', 'terms' => $terms, 'period_start' => $trial ? now() : null, 'period_end' => $trial ? now()->addDays($plan->trial_days) : null]);
            if (! $trial) {
                BillingInvoice::create(['tenant_id' => $store->tenant_id, 'subscription_id' => $subscription->id, 'number' => 'BILL-'.Str::upper(Str::random(12)), 'currency' => $plan->currency, 'amount_minor' => $plan->amount_minor, 'snapshot' => $terms]);
            }
            app(AccessService::class)->audit($store, 'subscription.created', (string) $subscription->id);
        }, 3);

        return back()->with('success', $data['trial'] ? 'Trial activated.' : 'Invoice created. Submit payment evidence for platform approval.');
    }

    public function change(Request $request, Store $store, Subscription $subscription, SubscriptionBillingService $billing): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'billing');
        abort_unless($subscription->tenant_id === $store->tenant_id, 404);
        $data = $request->validate([
            'intent' => 'required|in:renewal,plan_change',
            'plan_id' => 'required_if:intent,plan_change|nullable|integer',
            'plan_version' => 'required_if:intent,plan_change|nullable|integer|min:1',
        ]);
        $billing->requestChange(
            $store,
            $subscription,
            $data['intent'],
            isset($data['plan_id']) ? (int) $data['plan_id'] : null,
            isset($data['plan_version']) ? (int) $data['plan_version'] : null,
        );

        return back()->with('success', 'A billing request was created. Upload payment evidence; the plan changes after settlement approval.');
    }

    public function receipt(Request $request, Store $store, BillingInvoice $invoice): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'billing');
        abort_unless($invoice->tenant_id === $store->tenant_id && $invoice->status === 'pending', 404);
        $request->validate(['receipt' => 'required|file|mimes:pdf,jpg,jpeg,png|max:4096']);
        $invoice->update(['receipt_path' => $request->file('receipt')->store('billing/'.$store->tenant_id, 'local')]);

        return back()->with('success', 'Payment evidence uploaded. Access activates after settlement approval.');
    }

    public function cancel(Request $request, Store $store, Subscription $subscription): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'billing');
        abort_unless($subscription->tenant_id === $store->tenant_id, 404);
        app(SubscriptionBillingService::class)->cancel($store, $subscription);

        return back()->with('success', 'Renewal cancelled. Access continues until the end of the paid period.');
    }
}
