<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Invitation;
use App\Models\NotificationDelivery;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\Store;
use App\Models\StoreDomain;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Services\AccessService;
use App\Services\CommerceService;
use App\Services\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkspaceController extends Controller
{
    public function home(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        if ($request->user()->requiresEmailVerification()) {
            return redirect()->route('verification.notice');
        }
        $memberships = TenantMembership::where('user_id', $request->user()->id)->where('status', 'active')->get();
        $store = Store::whereIn('tenant_id', $memberships->pluck('tenant_id'))->get()->first(fn ($s) => app(AccessService::class)->membership($request->user(), $s));
        if (! $store) {
            return redirect()->route('vendor.register');
        }

        return app(VendorSessionController::class)->handoff($request, $store);
    }

    public function stores(Request $request): Response
    {
        $tenant = Tenant::where('owner_user_id', $request->user()->id)->firstOrFail();
        $stores = $tenant->stores()->get();

        return Inertia::render('Vendor/Stores', ['store' => $stores->first(), 'stores' => $stores]);
    }

    public function createStore(Request $request): RedirectResponse
    {
        throw ValidationException::withMessages(['store' => 'Each vendor may own one store. Use your existing dashboard or the vendor onboarding flow.']);
    }

    public function dashboard(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store);
        $paid = $store->orders()->where('payment_status', 'paid');
        $month = (clone $paid)->where('paid_at', '>=', now()->startOfMonth());

        return Inertia::render('Vendor/Dashboard', ['store' => $store, 'metrics' => [
            'sales' => (int) $month->sum('total_minor'), 'orders' => $store->orders()->where('created_at', '>=', now()->startOfMonth())->count(), 'customers' => $store->customers()->count(), 'products' => $store->products()->count(), 'unfulfilled' => $store->orders()->whereIn('status', ['confirmed', 'processing'])->where('fulfillment_status', '!=', 'fulfilled')->count(), 'low_stock' => ProductVariant::where('store_id', $store->id)->where('active', true)->whereRaw('on_hand - reserved <= reorder_point')->count(),
        ], 'recentOrders' => $store->orders()->latest()->limit(6)->get(), 'salesSeries' => collect(range(6, 0))->map(function ($days) use ($store) {
            $date = now()->subDays($days);

            return ['label' => $date->format('D'), 'value' => (int) $store->orders()->where('payment_status', 'paid')->whereDate('paid_at', $date)->sum('total_minor')];
        }), 'topProducts' => DB::table('order_lines')->join('orders', 'orders.id', '=', 'order_lines.order_id')->where('orders.store_id', $store->id)->where('orders.payment_status', 'paid')->select('order_lines.name')->selectRaw('SUM(order_lines.quantity) as units, SUM(order_lines.quantity * order_lines.price_minor) as revenue')->groupBy('order_lines.name')->orderByDesc('units')->limit(5)->get()]);
    }

    public function settings(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');

        return Inertia::render('Vendor/Settings', ['store' => $store, 'domains' => StoreDomain::where('store_id', $store->id)->get()]);
    }

    public function updateSettings(Request $request, Store $store): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');
        abort_if(in_array($store->status, ['suspended', 'archived'], true), 403, 'Contact your administrator to restore this store.');
        $data = $request->validate([
            'name' => 'required|string|max:150', 'slug' => ['required', Rule::in([$store->slug])],
            'currency' => ['required', Rule::in(['USD', 'EUR', 'GBP', 'INR', 'JPY', 'KWD', 'CAD', 'AUD', 'AED'])],
            'locale' => 'required|in:en,fr,es,de,ar,hi', 'timezone' => 'required|timezone', 'theme' => 'required|in:electronics,fashion,furniture,grocery,kids,manti', 'status' => 'required|in:draft,published,maintenance',
            'settings' => 'required|array', 'settings.tagline' => 'nullable|string|max:250', 'settings.about' => 'nullable|string|max:5000', 'settings.support_email' => 'nullable|email|max:200', 'settings.phone' => 'nullable|string|max:40', 'settings.address' => 'nullable|string|max:1000', 'settings.accent' => 'required|regex:/^#[a-fA-F0-9]{6}$/', 'settings.guest_checkout' => 'required|boolean', 'settings.minimum_order_minor' => 'required|integer|min:0|max:100000000', 'settings.return_days' => 'required|integer|min:0|max:365', 'settings.payment_methods' => 'required|array|min:1', 'settings.payment_methods.*' => 'in:offline,cod', 'settings.payment_instructions' => 'nullable|string|max:3000',
        ]);
        DB::transaction(function () use ($store, $data) {
            Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            if ($store->storefrontState && ($data['theme'] !== $store->theme || strcasecmp($data['settings']['accent'], $store->settings['accent'] ?? '#059669') !== 0)) {
                throw ValidationException::withMessages(['theme' => 'Storefront design is managed in Themes. Save and publish changes there.']);
            }
            if ($data['currency'] !== $store->currency && ($store->products()->exists() || $store->orders()->exists())) {
                throw ValidationException::withMessages(['currency' => 'Currency cannot change after catalog prices or orders exist.']);
            }
            if ($data['status'] === 'published') {
                app(EntitlementService::class)->active($store->tenant);
                if (! $store->products()->where('status', 'published')->exists()) {
                    throw ValidationException::withMessages(['status' => 'Publish at least one product before opening your store.']);
                }
            }
            $data['currency_exponent'] = match ($data['currency']) {
                'JPY' => 0, 'KWD' => 3, default => 2
            };
            $store->update($data);
            app(AccessService::class)->audit($store, 'store.settings_updated', (string) $store->id);
        });

        return back()->with('success', 'Store settings saved.');
    }

    public function inventory(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'inventory');

        return Inertia::render('Vendor/Inventory', ['store' => $store, 'filters' => $request->only('search', 'low'), 'variants' => ProductVariant::where('store_id', $store->id)->with('product:id,name')->where('active', true)->when($request->filled('search'), fn ($q) => $q->where('sku', 'like', '%'.$request->string('search')->substr(0, 120).'%'))->when($request->boolean('low'), fn ($q) => $q->whereRaw('on_hand - reserved <= reorder_point'))->latest()->paginate(20, ['*'], 'variants_page')->withQueryString(), 'simpleProducts' => Product::where('store_id', $store->id)->where('type', 'simple')->when($request->filled('search'), fn ($q) => $q->where('sku', 'like', '%'.$request->string('search')->substr(0, 120).'%'))->when($request->boolean('low'), fn ($q) => $q->whereRaw('on_hand - reserved <= reorder_point'))->latest()->paginate(20, ['*'], 'simple_page')->withQueryString(), 'movements' => InventoryMovement::where('store_id', $store->id)->with(['variant:id,sku', 'product:id,sku'])->latest()->limit(20)->get()]);
    }

    public function adjust(Request $request, Store $store, ProductVariant $variant): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'inventory');
        abort_unless($variant->store_id === $store->id, 404);
        $data = $request->validate(['quantity' => 'required|integer|not_in:0|min:-1000000|max:1000000', 'reason' => 'required|string|min:3|max:250']);
        app(CommerceService::class)->adjust($variant, $data['quantity'], $data['reason'], $request->user()->id);

        return back()->with('success', 'Stock adjustment recorded.');
    }

    public function adjustProduct(Request $request, Store $store, Product $product): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'inventory');
        abort_unless($product->store_id === $store->id && $product->type === 'simple', 404);
        $data = $request->validate(['quantity' => 'required|integer|not_in:0|min:-1000000|max:1000000', 'reason' => 'required|string|min:3|max:250']);
        app(CommerceService::class)->adjustProduct($product, $data['quantity'], $data['reason'], $request->user()->id);

        return back()->with('success', 'Stock adjustment recorded.');
    }

    public function customers(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'customers');

        return Inertia::render('Vendor/Customers', ['store' => $store, 'filters' => $request->only('search'), 'customers' => $store->customers()->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$request->string('search')->substr(0, 120).'%')->orWhere('email', 'like', '%'.$request->string('search')->substr(0, 120).'%')))->latest()->paginate(20)->withQueryString()]);
    }

    public function customerStatus(Request $request, Store $store, Customer $customer): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'customers');
        abort_unless($customer->store_id === $store->id, 404);
        $customer->update($request->validate(['status' => 'required|in:active,blocked']));
        app(AccessService::class)->audit($store, 'customer.status_changed', (string) $customer->id);

        return back()->with('success', 'Customer updated.');
    }

    public function team(Request $request, Store $store): Response
    {
        Gate::authorize('update', $store);

        return Inertia::render('Vendor/Team', ['store' => $store, 'members' => TenantMembership::where('tenant_id', $store->tenant_id)->with('user:id,name,email')->get(), 'invitations' => Invitation::where('tenant_id', $store->tenant_id)->whereNull('accepted_at')->latest()->get(['id', 'email', 'role', 'expires_at']), 'roles' => array_keys(AccessService::ROLES)]);
    }

    public function invite(Request $request, Store $store): RedirectResponse
    {
        Gate::authorize('update', $store);
        app(AccessService::class)->store($request->user(), $store, 'settings');
        $data = $request->validate(['email' => 'required|email|max:200', 'role' => ['required', Rule::in(array_keys(AccessService::ROLES))]]);
        $token = Str::random(64);
        DB::transaction(function () use ($store, $data, $token) {
            Tenant::whereKey($store->tenant_id)->lockForUpdate()->firstOrFail();
            app(EntitlementService::class)->checkStaffInvitation($store);
            Invitation::create($data + ['tenant_id' => $store->tenant_id, 'permissions' => AccessService::ROLES[$data['role']], 'store_ids' => [$store->id], 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(7)]);
        });
        $link = route('invitations.join', $token);
        NotificationDelivery::create(['store_id' => $store->id, 'event_key' => 'invitation:'.Str::uuid(), 'recipient' => $data['email'], 'subject' => 'Join '.$store->name, 'body' => 'Sign in or register using this email, then accept your invitation: '.$link]);

        return back()->with('success', 'Invitation created and queued for email delivery.')->with('invitationUrl', $link);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        DB::transaction(function () use ($request, $token) {
            $tenantId = Invitation::where('token_hash', hash('sha256', $token))->value('tenant_id');
            Tenant::whereKey($tenantId)->lockForUpdate()->firstOrFail();
            $invitation = Invitation::where('token_hash', hash('sha256', $token))->lockForUpdate()->firstOrFail();
            abort_unless(! $invitation->accepted_at && $invitation->expires_at->isFuture() && strcasecmp($invitation->email, $request->user()->email) === 0, 403);
            if ($request->user()->store()->where('tenant_id', '!=', $invitation->tenant_id)->exists()) {
                throw ValidationException::withMessages(['invitation' => 'Store owners can manage only their own store. Use a separate staff account for this invitation.']);
            }
            $store = Store::where('tenant_id', $invitation->tenant_id)->firstOrFail();
            app(EntitlementService::class)->checkStaffInvitation($store, $invitation->id);
            $existing = TenantMembership::where('tenant_id', $invitation->tenant_id)->where('user_id', $request->user()->id)->first();
            abort_if($existing?->role === 'owner', 403);
            TenantMembership::updateOrCreate(['tenant_id' => $invitation->tenant_id, 'user_id' => $request->user()->id], ['role' => $invitation->role, 'permissions' => $invitation->permissions, 'store_ids' => $invitation->store_ids, 'status' => 'active']);
            $invitation->update(['accepted_at' => now()]);
        });

        return redirect()->route('dashboard')->with('success', 'Invitation accepted.');
    }

    public function removeMember(Request $request, Store $store, TenantMembership $member): RedirectResponse
    {
        Gate::authorize('update', $store);
        abort_unless($member->tenant_id === $store->tenant_id, 404);
        abort_if($member->role === 'owner', 403, 'The owner cannot be removed.');
        $member->update(['status' => 'revoked']);
        app(AccessService::class)->audit($store, 'membership.revoked', (string) $member->id);

        return back()->with('success', 'Team access revoked.');
    }

    public function domain(Request $request, Store $store): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');
        $data = $request->validate(['host' => ['required', 'lowercase', 'regex:/^(?!.*(?:localhost|\.local$))(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,63}$/', 'max:253', 'unique:store_domains,host']]);
        StoreDomain::create($data + ['store_id' => $store->id, 'verification_token' => 'commerce-'.Str::random(40)]);

        return back()->with('success', 'Domain added. Publish the DNS TXT record shown below.');
    }

    public function verifyDomain(Request $request, Store $store, StoreDomain $domain): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');
        abort_unless($domain->store_id === $store->id, 404);
        $records = dns_get_record('_commerce.'.$domain->host, DNS_TXT) ?: [];
        $found = collect($records)->contains(fn ($record) => ($record['txt'] ?? '') === $domain->verification_token);
        if (! $found) {
            throw ValidationException::withMessages(['host' => 'DNS proof not found. DNS propagation may take time.']);
        }
        $domain->update(['status' => 'verified', 'verified_at' => now()]);

        return back()->with('success', 'Domain ownership verified. TLS and host routing must be provisioned before activation.');
    }

    public function reports(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'reports');
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();
        $orders = $store->orders()->where('payment_status', 'paid')->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to);
        $totals = ['gross' => (int) (clone $orders)->sum('subtotal_minor'), 'discounts' => (int) (clone $orders)->sum('discount_minor'), 'shipping' => (int) (clone $orders)->sum('shipping_minor'), 'tax' => (int) (clone $orders)->sum('tax_minor'), 'collected' => (int) (clone $orders)->sum('total_minor'), 'orders' => (clone $orders)->count(), 'refunds' => (int) Refund::whereHas('order', fn ($q) => $q->where('store_id', $store->id))->where('status', 'succeeded')->whereDate('updated_at', '>=', $from)->whereDate('updated_at', '<=', $to)->sum('amount_minor')];

        return Inertia::render('Vendor/Reports', ['store' => $store, 'totals' => $totals, 'filters' => ['from' => $from, 'to' => $to]]);
    }

    public function export(Request $request, Store $store): StreamedResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'reports');
        app(AccessService::class)->audit($store, 'orders.exported', (string) $store->id);

        return response()->streamDownload(function () use ($store) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Number', 'Placed at UTC', 'Currency', 'Subtotal minor', 'Discount minor', 'Shipping minor', 'Tax minor', 'Total minor', 'Payment', 'Order status']);
            foreach ($store->orders()->orderBy('id')->cursor() as $order) {
                $row = [$order->number, $order->created_at->toIso8601String(), $order->currency, $order->subtotal_minor, $order->discount_minor, $order->shipping_minor, $order->tax_minor, $order->total_minor, $order->payment_status, $order->status];
                fputcsv($file, array_map(fn ($value) => is_string($value) && preg_match('/^[=+@\-\t\r]/', $value) ? "'".$value : $value, $row));
            }
            fclose($file);
        }, 'orders-'.$store->id.'.csv', ['Content-Type' => 'text/csv', 'Cache-Control' => 'no-store']);
    }

    public function activity(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'settings');

        return Inertia::render('Shared/ReadTable', ['store' => $store, 'title' => 'Activity log', 'columns' => ['actor', 'action', 'subject', 'created_at'], 'records' => AuditLog::where('store_id', $store->id)->latest()->paginate(30)]);
    }
}
