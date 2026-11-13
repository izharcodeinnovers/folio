<?php

namespace App\Services;

use App\Models\BillingInvoice;
use App\Models\Plan;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionBillingService
{
    public function requestChange(Store $store, Subscription $current, string $intent, ?int $planId, ?int $planVersion): Subscription
    {
        return DB::transaction(function () use ($store, $current, $intent, $planId, $planVersion): Subscription {
            Tenant::whereKey($store->tenant_id)->lockForUpdate()->firstOrFail();
            $current = Subscription::where('tenant_id', $store->tenant_id)->effective()->whereKey($current->id)->lockForUpdate()->first();
            if (! $current) {
                throw ValidationException::withMessages(['subscription' => 'Your subscription has changed or expired. Refresh Billing to choose a plan.']);
            }
            $this->ensureNoPendingChange($store->tenant_id);

            $terms = $current->terms;
            $targetPlanId = $current->plan_id;
            if ($intent === 'plan_change') {
                $plan = Plan::where('active', true)->lockForUpdate()->find($planId);
                if (! $plan) {
                    throw ValidationException::withMessages(['plan_id' => 'This plan is no longer available. Refresh Billing to review the current plans.']);
                }
                if ($plan->version !== $planVersion) {
                    throw ValidationException::withMessages(['plan_id' => 'This plan was updated. Refresh Billing to review its latest price and limits.']);
                }
                if ($plan->id === $current->plan_id && $plan->version === ($terms['version'] ?? 1)) {
                    throw ValidationException::withMessages(['plan_id' => 'Use Renew current plan to keep your existing price and limits.']);
                }
                $terms = $plan->toArray();
                $terms['entitlements']['stores'] = 1;
                $targetPlanId = $plan->id;
            }

            $subscription = Subscription::create([
                'tenant_id' => $store->tenant_id,
                'plan_id' => $targetPlanId,
                'previous_subscription_id' => $current->id,
                'intent' => $intent === 'renewal' ? 'renewal' : 'plan_change',
                'status' => 'incomplete',
                'terms' => $terms,
                'period_start' => $current->status === 'trialing' ? null : $current->period_end,
            ]);
            BillingInvoice::create([
                'tenant_id' => $store->tenant_id,
                'subscription_id' => $subscription->id,
                'number' => 'BILL-'.Str::upper(Str::random(12)),
                'currency' => $terms['currency'],
                'amount_minor' => $terms['amount_minor'],
                'snapshot' => $terms,
            ]);
            app(AccessService::class)->audit($store, 'subscription.change_requested', (string) $subscription->id, [
                'previous_subscription_id' => $current->id,
                'intent' => $subscription->intent,
                'plan_id' => $targetPlanId,
            ]);

            return $subscription;
        }, 3);
    }

    public function ensureNoPendingChange(int $tenantId): void
    {
        if (Subscription::where('tenant_id', $tenantId)->where(fn ($query) => $query->where('status', 'incomplete')
            ->orWhere(fn ($query) => $query->where('status', 'scheduled')->where('period_start', '>', now())))->exists()) {
            throw ValidationException::withMessages(['subscription' => 'A pending request or paid upcoming period already exists. Cancel an unpaid request before choosing another plan.']);
        }
    }

    public function approve(BillingInvoice $invoice, string $reference): void
    {
        DB::transaction(function () use ($invoice, $reference): void {
            Tenant::whereKey($invoice->tenant_id)->lockForUpdate()->firstOrFail();
            $invoice = BillingInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($invoice->status === 'paid') {
                return;
            }
            if ($invoice->status !== 'pending') {
                throw ValidationException::withMessages(['invoice' => 'Only pending invoices may be settled.']);
            }
            $subscription = $invoice->subscription()->lockForUpdate()->firstOrFail();
            if ($subscription->status !== 'incomplete' || $subscription->tenant_id !== $invoice->tenant_id) {
                throw ValidationException::withMessages(['invoice' => 'This subscription is no longer awaiting payment.']);
            }
            if ($invoice->currency !== ($subscription->terms['currency'] ?? null)
                || (int) $invoice->amount_minor !== (int) ($subscription->terms['amount_minor'] ?? -1)) {
                throw ValidationException::withMessages(['invoice' => 'The invoice does not match the purchased subscription terms.']);
            }
            $other = Subscription::where('tenant_id', $invoice->tenant_id)->whereKeyNot($subscription->id)->effective()->lockForUpdate()->get();
            if ($other->contains(fn (Subscription $effective) => $effective->id !== $subscription->previous_subscription_id)
                || Subscription::where('tenant_id', $invoice->tenant_id)->where('status', 'scheduled')->where('period_start', '>', now())->exists()) {
                throw ValidationException::withMessages(['invoice' => 'Another effective subscription or paid upcoming period already exists.']);
            }

            $previous = $subscription->previous_subscription_id
                ? Subscription::where('tenant_id', $invoice->tenant_id)->whereKey($subscription->previous_subscription_id)->lockForUpdate()->firstOrFail()
                : null;
            $start = now();
            if ($previous && in_array($previous->status, ['active', 'scheduled'], true) && $previous->period_end?->isFuture()) {
                $start = $previous->period_end->copy();
            }
            if ($previous?->status === 'trialing') {
                $previous->update(['status' => 'expired', 'period_end' => now()]);
            }
            if ($previous) {
                $previous->update(['cancel_at_period_end' => false]);
            }
            $end = $subscription->terms['interval'] === 'year' ? $start->copy()->addYearNoOverflow() : $start->copy()->addMonthNoOverflow();
            $invoice->update(['status' => 'paid', 'paid_at' => now(), 'settlement_reference' => $reference]);
            $subscription->update(['status' => $start->isFuture() ? 'scheduled' : 'active', 'period_start' => $start, 'period_end' => $end]);
            app(AccessService::class)->audit(null, 'billing.offline_settlement_approved', $invoice->number, [
                'reference' => $reference,
                'subscription_id' => $subscription->id,
                'effective_at' => $start->toIso8601String(),
            ]);
        }, 3);
    }

    public function cancel(Store $store, Subscription $subscription): void
    {
        DB::transaction(function () use ($store, $subscription): void {
            Tenant::whereKey($store->tenant_id)->lockForUpdate()->firstOrFail();
            $subscription = Subscription::where('tenant_id', $store->tenant_id)->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if (($subscription->status === 'scheduled' && $subscription->period_start?->isFuture())
                || Subscription::where('tenant_id', $store->tenant_id)->where('previous_subscription_id', $subscription->id)->where('status', 'scheduled')->where('period_start', '>', now())->exists()) {
                throw ValidationException::withMessages(['subscription' => 'The next period has already been paid. Contact platform support to request a cancellation and refund.']);
            }
            if ($subscription->status === 'incomplete') {
                $subscription->invoices()->where('status', 'pending')->update(['status' => 'cancelled']);
                $subscription->update(['status' => 'cancelled', 'period_end' => now(), 'cancel_at_period_end' => true]);
            } elseif (in_array($subscription->status, ['active', 'trialing', 'scheduled'], true)) {
                $pending = Subscription::where('tenant_id', $store->tenant_id)->where('previous_subscription_id', $subscription->id)->where('status', 'incomplete')->lockForUpdate()->get();
                foreach ($pending as $request) {
                    $request->invoices()->where('status', 'pending')->update(['status' => 'cancelled']);
                    $request->update(['status' => 'cancelled', 'period_end' => now()]);
                }
                $subscription->update(['cancel_at_period_end' => true]);
            } else {
                throw ValidationException::withMessages(['subscription' => 'This subscription cannot be cancelled.']);
            }
            app(AccessService::class)->audit($store, 'subscription.cancellation_requested', (string) $subscription->id);
        }, 3);
    }
}
