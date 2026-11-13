<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePlanTierRequest;
use App\Models\Plan;
use App\Services\AccessService;
use App\Services\StoreFeatures;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminPlanController extends Controller
{
    public function index(): Response
    {
        app(AccessService::class)->platform('billing');

        return Inertia::render('Admin/Plans', [
            'tiers' => Plan::whereIn('tier', ['basic', 'standard', 'premium'])->get()->groupBy('tier'),
            'modules' => StoreFeatures::MODULES,
        ]);
    }

    public function update(UpdatePlanTierRequest $request, string $tier): RedirectResponse
    {
        abort_unless(in_array($tier, ['basic', 'standard', 'premium'], true), 404);
        $data = $request->validated();
        DB::transaction(function () use ($tier, $data): void {
            $plans = Plan::where('tier', $tier)->orderBy('id')->lockForUpdate()->get();
            abort_unless($plans->count() === 2, 404);
            $features = array_map(fn ($enabled): bool => (bool) $enabled, $data['features']);
            $entitlements = ['products' => (int) $data['product_limit'], 'orders' => (int) $data['order_limit'], 'stores' => 1, 'staff' => (int) $data['staff_limit']];
            foreach ($plans as $plan) {
                $plan->fill([
                    'amount_minor' => $data[$plan->interval === 'month' ? 'monthly_amount_minor' : 'yearly_amount_minor'],
                    'trial_days' => $data['trial_days'], 'active' => $data['active'],
                    'features' => $features == $plan->features ? $plan->features : $features,
                    'entitlements' => $entitlements == $plan->entitlements ? $plan->entitlements : $entitlements,
                ]);
                if ($plan->isDirty()) {
                    $plan->version++;
                    $plan->save();
                }
            }
            app(AccessService::class)->audit(null, 'platform.plan_tier.saved', $tier, $data);
        });

        return back()->with('success', __('Subscription tier saved.'));
    }
}
