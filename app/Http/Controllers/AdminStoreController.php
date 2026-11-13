<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminStoreRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Store;
use App\Models\StoreType;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStoreController extends Controller
{
    public function index(Request $request): Response
    {
        app(AccessService::class)->platform('stores');
        $filters = $request->validate(['search' => 'nullable|string|max:120', 'status' => 'nullable|in:draft,published,maintenance,suspended,archived', 'store_type_id' => 'nullable|integer|exists:store_types,id', 'vendor' => 'nullable|integer|exists:users,id', 'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $stores = Store::with(['owner:id,name,email', 'storeType:id,name', 'tenant:id,status'])->withCount(['products', 'orders', 'customers'])->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%')->orWhere('slug', 'like', '%'.$request->string('search').'%')))->when($request->filled('status'), fn ($q) => $q->where('status', $filters['status']))->when($request->filled('store_type_id'), fn ($q) => $q->where('store_type_id', $filters['store_type_id']))->when($request->filled('vendor'), fn ($q) => $q->where('user_id', $filters['vendor']))->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $filters['to']))->latest('id')->paginate(15)->withQueryString();

        return Inertia::render('Admin/Stores', ['stores' => $stores, 'filters' => $filters, 'types' => StoreType::orderBy('sort_order')->get(['id', 'name'])]);
    }

    public function show(Store $store): Response
    {
        app(AccessService::class)->platform('stores');

        return Inertia::render('Admin/StoreDetail', ['store' => $store->load(['owner:id,name,email', 'storeType', 'tenant'])->loadCount(['products', 'orders', 'customers']), 'types' => StoreType::where('is_active', true)->orWhere('id', $store->store_type_id)->orderBy('name')->get(['id', 'name']), 'orders' => $store->orders()->latest()->paginate(10)]);
    }

    public function update(AdminStoreRequest $request, Store $store): RedirectResponse
    {
        app(AccessService::class)->platform('stores');
        $data = $request->validated();
        DB::transaction(function () use ($store, $data): void {
            $tenant = Tenant::whereKey($store->tenant_id)->lockForUpdate()->firstOrFail();
            $locked = Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            if ($locked->storefrontState && $locked->store_type_id !== $data['store_type_id'] && ! $locked->storefrontState->publishedConfiguration->installation->theme->storeTypes()->whereKey($data['store_type_id'])->exists()) {
                throw ValidationException::withMessages(['store_type_id' => 'The active storefront theme is incompatible with this store type. Publish a compatible theme first.']);
            }
            $before = $locked->only(['name', 'status', 'store_type_id']);
            $locked->update(['name' => $data['name'], 'status' => $data['status'], 'store_type_id' => $data['store_type_id'], 'settings' => array_merge($locked->settings ?? [], $data['settings'])]);
            $tenant->update(['status' => $data['tenant_status'], 'suspension_reason' => $data['tenant_status'] === 'active' ? null : $data['reason']]);
            app(AccessService::class)->audit($locked, 'admin.store_updated', (string) $locked->id, ['before' => $before, 'after' => $locked->only(['name', 'status', 'store_type_id']), 'tenant_status' => $data['tenant_status'], 'reason' => $data['reason']]);
        });

        return back()->with('success', 'Store and vendor status updated. History has been preserved.');
    }

    public function vendors(Request $request): Response
    {
        app(AccessService::class)->platform('tenants');
        $request->validate(['search' => 'nullable|string|max:120', 'status' => 'nullable|in:active,suspended']);
        $vendors = User::whereHas('store')->with(['store.storeType:id,name', 'store.tenant:id,status'])->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%')->orWhere('email', 'like', '%'.$request->string('search').'%')))->when($request->filled('status'), fn ($q) => $q->whereHas('store.tenant', fn ($q) => $q->where('status', $request->input('status'))))->latest('id')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Vendors', ['vendors' => $vendors, 'filters' => $request->only('search', 'status')]);
    }

    public function vendor(User $vendor): Response
    {
        app(AccessService::class)->platform('tenants');

        return $this->show($vendor->store()->firstOrFail());
    }

    public function recovery(User $vendor): RedirectResponse
    {
        app(AccessService::class)->platform('tenants');
        abort_unless($vendor->store()->exists(), 404);
        $status = Password::broker('users')->sendResetLink(['email' => $vendor->email]);
        if ($status !== Password::ResetLinkSent) {
            throw ValidationException::withMessages(['recovery' => __($status)]);
        }
        app(AccessService::class)->audit($vendor->store, 'admin.vendor_recovery_sent', (string) $vendor->id);

        return back()->with('success', 'A password recovery link was emailed to the vendor.');
    }

    public function reports(Request $request): Response|StreamedResponse
    {
        app(AccessService::class)->platform('reports');
        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'export' => 'nullable|boolean']);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();
        $orders = Order::where('payment_status', 'paid')->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to);
        if ($request->boolean('export')) {
            app(AccessService::class)->audit(null, 'admin.sales_exported', $from.' / '.$to);

            return response()->streamDownload(function () use ($orders): void {
                $stream = fopen('php://output', 'w');
                fputcsv($stream, ['Order ID', 'Store ID', 'Currency', 'Total minor', 'Paid at']);
                foreach ($orders->orderBy('id')->cursor() as $order) {
                    fputcsv($stream, [$order->id, $order->store_id, $order->currency, $order->total_minor, $order->paid_at]);
                }
                fclose($stream);
            }, 'sales.csv', ['Content-Type' => 'text/csv', 'Cache-Control' => 'no-store']);
        }

        return Inertia::render('Admin/Reports', ['filters' => compact('from', 'to'), 'totals' => (clone $orders)->select('currency')->selectRaw('COUNT(*) as orders, SUM(total_minor) as total_minor')->groupBy('currency')->get(), 'series' => (clone $orders)->selectRaw('DATE(paid_at) as date, currency, SUM(total_minor) as total_minor')->groupByRaw('DATE(paid_at), currency')->orderBy('date')->get(), 'metrics' => ['vendors' => User::whereHas('store')->count(), 'published' => Store::where('status', 'published')->whereHas('tenant', fn ($q) => $q->where('status', 'active'))->count(), 'suspended' => Store::where(fn ($q) => $q->where('status', 'suspended')->orWhereHas('tenant', fn ($q) => $q->where('status', 'suspended')))->count(), 'customers' => Customer::count(), 'orders' => (clone $orders)->count()]]);
    }
}
