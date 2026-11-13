<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BillingInvoice;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Page;
use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AccessService;
use App\Services\ResourceRegistry;
use App\Services\SubscriptionBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PlatformController extends Controller
{
    public function login(): Response
    {
        return Inertia::render('Auth/PanelLogin', ['panel' => 'platform', 'title' => 'Admin workspace', 'postUrl' => route('admin.login.store')]);
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::guard('platform')->attempt($credentials + ['active' => true, 'role' => 'admin'])) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match an active platform account.']);
        }
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('platform')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function dashboard(Request $request): Response
    {
        app(AccessService::class)->platform('dashboard');

        $data = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = $data['from'] ?? now()->startOfMonth()->toDateString();
        $to = $data['to'] ?? now()->toDateString();
        $sales = Order::where('payment_status', 'paid')->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to);

        return Inertia::render('Platform/Dashboard', [
            'filters' => compact('from', 'to'),
            'sales' => $sales->select('currency')->selectRaw('SUM(total_minor) as total, COUNT(*) as orders')->groupBy('currency')->get(),
            'metrics' => [
                'vendors' => User::whereHas('store')->count(),
                'stores' => Store::count(),
                'published' => Store::where('status', 'published')->whereHas('tenant', fn ($q) => $q->where('status', 'active'))->count(),
                'suspended' => Store::where(fn ($q) => $q->where('status', 'suspended')->orWhereHas('tenant', fn ($q) => $q->where('status', 'suspended')))->count(),
                'customers' => Customer::count(),
                'orders' => Order::whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->count(),
                'active_subscriptions' => Subscription::effective()->count(),
                'support' => SupportTicket::whereNull('customer_id')->whereIn('status', ['open', 'in_progress'])->count(),
            ],
            'receipts' => BillingInvoice::where('status', 'paid')->select('currency')->selectRaw('SUM(amount_minor) as total')->groupBy('currency')->get(),
            'tenants' => Tenant::with('owner:id,name,email')->latest()->limit(6)->get(),
        ]);
    }

    private function definition(string $resource): array
    {
        return match ($resource) {
            'tenants' => ['model' => Tenant::class, 'title' => 'Organizations', 'permission' => 'tenants', 'search' => 'name', 'fields' => ['name' => 'required|string|max:150', 'billing_email' => 'required|email', 'status' => 'required|in:active,suspended,closed', 'suspension_reason' => 'required_unless:status,active|nullable|string|max:2000'], 'readonly' => true],
            'plans' => ['model' => Plan::class, 'title' => 'Plans & pricing', 'permission' => 'billing', 'search' => 'name', 'fields' => ['name' => 'required|string|max:120', 'code' => 'required|alpha_dash|max:80', 'amount_minor' => 'required|integer|min:0|max:100000000', 'currency' => 'required|in:USD,EUR,GBP,INR,JPY,KWD,CAD,AUD,AED', 'interval' => 'required|in:month,year', 'trial_days' => 'required|integer|min:0|max:90', 'product_limit' => 'required|integer|min:0|max:1000000', 'order_limit' => 'required|integer|min:0|max:10000000', 'store_limit' => 'required|integer|in:1', 'staff_limit' => 'required|integer|min:0|max:1000', 'active' => 'required|boolean']],
            'staff' => ['model' => PlatformAdmin::class, 'title' => 'Platform staff', 'permission' => 'staff', 'search' => 'name', 'fields' => ['name' => 'required|string|max:120', 'email' => 'required|email|max:200', 'password' => 'nullable|string|min:12|max:200', 'role' => 'required|in:admin', 'active' => 'required|boolean']],
            'content' => ['model' => Page::class, 'title' => 'Platform content', 'permission' => 'content', 'search' => 'title', 'fields' => ResourceRegistry::get('pages')['fields']],
            'support' => ['model' => SupportTicket::class, 'title' => 'Vendor support', 'permission' => 'support', 'search' => 'subject', 'fields' => ['subject' => 'required|string|max:200', 'body' => 'required|string|max:10000', 'priority' => 'required|in:low,normal,high,urgent', 'status' => 'required|in:open,in_progress,resolved,closed'], 'readonly' => true],
            default => abort(404),
        };
    }

    public function index(Request $request, string $resource): Response
    {
        $d = $this->definition($resource);
        app(AccessService::class)->platform($d['permission']);
        $query = $d['model']::query();
        if ($resource === 'content') {
            $query->whereNull('store_id');
        }
        if ($resource === 'support') {
            $query->whereNull('customer_id');
        }
        $records = $query->when($request->filled('search'), fn ($q) => $q->where($d['search'], 'like', '%'.$request->string('search')->substr(0, 120).'%'))->latest()->paginate(20)->withQueryString();

        return Inertia::render('Shared/Resources', ['platform' => true, 'title' => $d['title'], 'resource' => $resource, 'fields' => ResourceRegistry::fields($d), 'baseUrl' => route('admin.resources.index', $resource), 'readonly' => $d['readonly'] ?? false, 'filters' => $request->only('search'), 'records' => $records]);
    }

    public function save(Request $request, string $resource, ?int $record = null): RedirectResponse
    {
        $d = $this->definition($resource);
        $actor = app(AccessService::class)->platform($d['permission']);
        abort_if(in_array($resource, ['tenants', 'support'], true) && ! $record, 403);
        abort_if($resource === 'plans', 403, 'Manage subscription tiers in Plans & pricing.');
        $model = $record ? $d['model']::findOrFail($record) : new $d['model'];
        if ($resource === 'content') {
            abort_unless($model->store_id === null, 404);
        }
        if ($resource === 'support') {
            abort_unless($model->customer_id === null, 404);
        }
        $rules = $d['fields'];
        if ($resource === 'staff') {
            $rules['email'] = ['required', 'email', Rule::unique('platform_admins')->ignore($model->id)];
        }
        if ($resource === 'plans') {
            $rules['code'] = ['required', 'alpha_dash', Rule::unique('plans')->ignore($model->id)];
        }
        $data = $request->validate($rules);
        DB::transaction(function () use ($data, $resource, $model, $record) {
            if ($resource === 'plans') {
                $data['entitlements'] = ['products' => $data['product_limit'], 'orders' => $data['order_limit'], 'stores' => 1, 'staff' => $data['staff_limit']];
                unset($data['product_limit'], $data['order_limit'], $data['store_limit'], $data['staff_limit']);
                if ($record) {
                    $data['version'] = $model->version + 1;
                }
            }
            if ($resource === 'staff') {
                $admins = PlatformAdmin::where('role', 'admin')->where('active', true)->lockForUpdate()->get();
                if ($model->role === 'admin' && $model->active && ($data['role'] !== 'admin' || ! $data['active']) && $admins->count() <= 1) {
                    throw ValidationException::withMessages(['role' => 'Keep at least one active Admin.']);
                }
                if (! $record && empty($data['password'])) {
                    throw ValidationException::withMessages(['password' => 'A password is required for new staff.']);
                }
                if (empty($data['password'])) {
                    unset($data['password']);
                }
                $data['permissions'] = AccessService::PLATFORM_ADMIN_PERMISSIONS;
            }
            $model->fill($data);
            $model->save();
            app(AccessService::class)->audit(null, 'platform.'.$resource.'.saved', (string) $model->id);
        });

        return back()->with('success', 'Changes saved.');
    }

    public function destroy(Request $request, string $resource, int $record): RedirectResponse
    {
        abort_if($resource === 'plans', 403, 'Archive subscription tiers in Plans & pricing.');
        $d = $this->definition($resource);
        app(AccessService::class)->platform($d['permission']);
        abort_unless(in_array($resource, ['content'], true), 403, 'Deactivate or close records to preserve history.');
        $model = $d['model']::whereNull('store_id')->findOrFail($record);
        $model->delete();
        app(AccessService::class)->audit(null, 'platform.'.$resource.'.deleted', (string) $record);

        return back()->with('success', 'Record deleted.');
    }

    public function billing(): Response
    {
        app(AccessService::class)->platform('billing');

        return Inertia::render('Platform/Billing', ['invoices' => BillingInvoice::with(['tenant:id,name', 'subscription:id,plan_id,intent,period_start,terms'])->latest()->paginate(25)]);
    }

    public function approveInvoice(Request $request, BillingInvoice $invoice): RedirectResponse
    {
        app(AccessService::class)->platform('billing');
        $request->validate(['reference' => 'required|string|min:3|max:200']);
        app(SubscriptionBillingService::class)->approve($invoice, $request->string('reference')->toString());

        return back()->with('success', 'Settlement approved. The subscription starts on its effective date.');
    }

    public function rejectInvoice(Request $request, BillingInvoice $invoice): RedirectResponse
    {
        app(AccessService::class)->platform('billing');
        $data = $request->validate(['reason' => 'required|string|min:3|max:2000']);
        DB::transaction(function () use ($invoice, $data) {
            Tenant::whereKey($invoice->tenant_id)->lockForUpdate()->firstOrFail();
            $invoice = BillingInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($invoice->status !== 'pending') {
                throw ValidationException::withMessages(['invoice' => 'Only pending invoices can be rejected.']);
            }
            $invoice->update(['status' => 'rejected', 'rejection_reason' => $data['reason']]);
            $subscription = $invoice->subscription()->lockForUpdate()->firstOrFail();
            if ($subscription->status === 'incomplete') {
                $subscription->update(['status' => 'cancelled', 'period_end' => now()]);
            }
            app(AccessService::class)->audit(null, 'billing.invoice_rejected', $invoice->number, ['reason' => $data['reason']]);
        });

        return back()->with('success', 'Invoice rejected. The vendor may select another plan.');
    }

    public function receipt(BillingInvoice $invoice): BinaryFileResponse
    {
        app(AccessService::class)->platform('billing');
        abort_unless($invoice->receipt_path, 404);

        return response()->file(Storage::disk('local')->path($invoice->receipt_path), ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function operations(): Response
    {
        app(AccessService::class)->platform('operations');

        return Inertia::render('Shared/ReadTable', ['platform' => true, 'title' => 'Platform activity', 'columns' => ['actor', 'action', 'subject', 'created_at'], 'records' => AuditLog::latest()->paginate(30)]);
    }
}
