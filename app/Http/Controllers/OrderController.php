<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Store;
use App\Services\AccessService;
use App\Services\CommerceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'orders', false);

        return Inertia::render('Vendor/Orders', ['store' => $store, 'filters' => $request->only('search', 'status'), 'orders' => $store->orders()->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', '%'.$request->string('search')->substr(0, 120).'%')->orWhere('email', 'like', '%'.$request->string('search')->substr(0, 120).'%')))->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest()->paginate(20)->withQueryString()]);
    }

    public function show(Request $request, Store $store, Order $order): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'orders', false);
        abort_unless($order->store_id === $store->id, 404);

        return Inertia::render('Vendor/OrderDetail', ['store' => $store, 'order' => $order->load(['lines', 'payments', 'events', 'shipments.lines', 'returns.lines', 'refunds'])]);
    }

    public function action(Request $request, Store $store, Order $order, string $action): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, in_array($action, ['settle', 'refund'], true) ? 'finance' : 'orders');
        abort_unless($order->store_id === $store->id, 404);
        $commerce = app(CommerceService::class);
        match ($action) {
            'settle' => $commerce->settle($order, $request->validate(['reference' => 'required|string|min:3|max:200'])['reference']),
            'cancel' => $commerce->cancel($order, $request->validate(['reason' => 'required|string|min:3|max:1000'])['reason']),
            'ship' => $commerce->ship($order, $request->validate(['carrier' => 'required|string|max:100', 'tracking_number' => 'required|string|max:200', 'lines' => 'required|array|min:1', 'lines.*.id' => 'required|integer|distinct', 'lines.*.quantity' => 'required|integer|min:0|max:1000000'])),
            'refund' => $commerce->refund($order, $request->validate(['amount_minor' => 'required|integer|min:1|max:100000000000', 'reason' => 'required|string|min:3|max:2000'])),
            default => abort(404),
        };
        app(AccessService::class)->audit($store, 'order.'.$action, $order->number);

        return back()->with('success', 'Order updated.');
    }

    public function returnStatus(Request $request, Store $store, ReturnRequest $return): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'orders');
        abort_unless($return->order->store_id === $store->id, 404);
        $data = $request->validate(['status' => 'required|in:approved,rejected,received,resolved', 'resolution' => 'required|string|min:3|max:2000', 'restock' => 'required|boolean']);
        app(CommerceService::class)->resolveReturn($return, $data, $request->user()->id);

        return back()->with('success', 'Return updated.');
    }

    public function refundStatus(Request $request, Store $store, Refund $refund): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'finance');
        abort_unless($store->orders()->whereKey($refund->order_id)->exists(), 404);
        $data = $request->validate(['status' => 'required|in:succeeded,rejected', 'reference' => 'required|string|min:3|max:200']);
        app(CommerceService::class)->resolveRefund($refund, $data);

        return back()->with('success', 'Refund outcome recorded.');
    }
}
