<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Services\AccessService;
use App\Services\CommerceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminOrderController extends Controller
{
    public function index(Request $request): Response
    {
        app(AccessService::class)->platform('stores');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['pending_payment', 'confirmed', 'processing', 'completed', 'cancelled'])],
            'payment_status' => ['nullable', Rule::in(['pending', 'paid', 'failed', 'refunded'])],
            'fulfillment_status' => ['nullable', Rule::in(['unfulfilled', 'partial', 'fulfilled'])],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($filters['search'] ?? '');
        $orders = Order::query()->with(['store:id,name,slug,user_id', 'store.owner:id,name,email'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('number', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhereHas('store', fn ($store) => $store->where('name', 'like', '%'.$search.'%')->orWhereHas('owner', fn ($owner) => $owner->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')));
            }))
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->when(isset($filters['payment_status']), fn ($query) => $query->where('payment_status', $filters['payment_status']))
            ->when(isset($filters['fulfillment_status']), fn ($query) => $query->where('fulfillment_status', $filters['fulfillment_status']))
            ->when(isset($filters['store_id']), fn ($query) => $query->where('store_id', $filters['store_id']))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Orders', ['filters' => $filters, 'orders' => $orders]);
    }

    public function show(Order $order): Response
    {
        app(AccessService::class)->platform('stores');
        $order->load(['store:id,user_id,name,slug', 'store.owner:id,name,email', 'lines', 'payments', 'events', 'shipments.lines', 'returns.lines', 'refunds']);
        $order->payments->each(fn ($payment) => $payment->makeHidden('receipt_path'));

        return Inertia::render('Admin/OrderDetail', ['order' => $order]);
    }

    public function action(Request $request, Order $order, string $action): RedirectResponse
    {
        app(AccessService::class)->platform('stores');
        $commerce = app(CommerceService::class);
        match ($action) {
            'settle' => $commerce->settle($order, $request->validate(['reference' => 'required|string|min:3|max:200'])['reference']),
            'cancel' => $commerce->cancel($order, $request->validate(['reason' => 'required|string|min:3|max:1000'])['reason']),
            'ship' => $commerce->ship($order, $request->validate(['carrier' => 'required|string|max:100', 'tracking_number' => 'required|string|max:200', 'lines' => 'required|array|min:1', 'lines.*.id' => 'required|integer|distinct', 'lines.*.quantity' => 'required|integer|min:0|max:1000000'])),
            'refund' => $commerce->refund($order, $request->validate(['amount_minor' => 'required|integer|min:1|max:100000000000', 'reason' => 'required|string|min:3|max:2000'])),
            default => abort(404),
        };
        app(AccessService::class)->audit($order->store, 'order.'.$action, $order->number);

        return back()->with('success', 'Order updated.');
    }

    public function returnStatus(Request $request, ReturnRequest $return): RedirectResponse
    {
        app(AccessService::class)->platform('stores');
        $data = $request->validate(['status' => 'required|in:approved,rejected,received,resolved', 'resolution' => 'required|string|min:3|max:2000', 'restock' => 'required|boolean']);
        app(CommerceService::class)->resolveReturn($return, $data, null);
        app(AccessService::class)->audit($return->order->store, 'order.return.'.$data['status'], (string) $return->id);

        return back()->with('success', 'Return updated.');
    }

    public function refundStatus(Request $request, Refund $refund): RedirectResponse
    {
        app(AccessService::class)->platform('stores');
        $data = $request->validate(['status' => 'required|in:succeeded,rejected', 'reference' => 'required|string|min:3|max:200']);
        app(CommerceService::class)->resolveRefund($refund, $data);
        app(AccessService::class)->audit($refund->order->store, 'order.refund.'.$data['status'], (string) $refund->id);

        return back()->with('success', 'Refund outcome recorded.');
    }
}
