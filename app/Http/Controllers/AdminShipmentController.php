<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\AccessService;
use App\Services\CommerceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminShipmentController extends Controller
{
    public function index(Request $request): Response
    {
        app(AccessService::class)->platform('stores');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['shipped', 'delivered'])],
            'store_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($filters['search'] ?? '');
        $shipments = Shipment::query()->with(['order:id,store_id,number,customer_name,email,currency,total_minor', 'order.store:id,name,slug,user_id', 'order.store.owner:id,name,email'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('tracking_number', 'like', '%'.$search.'%')
                    ->orWhere('carrier', 'like', '%'.$search.'%')
                    ->orWhereHas('order', fn ($order) => $order->where('number', 'like', '%'.$search.'%')
                        ->orWhereHas('store', fn ($store) => $store->where('name', 'like', '%'.$search.'%')
                            ->orWhereHas('owner', fn ($owner) => $owner->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))));
            }))
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->when(isset($filters['store_id']), fn ($query) => $query->whereHas('order', fn ($order) => $order->where('store_id', $filters['store_id'])))
            ->orderByDesc('shipped_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Shipments', ['filters' => $filters, 'shipments' => $shipments]);
    }

    public function show(Shipment $shipment): Response
    {
        app(AccessService::class)->platform('stores');
        $shipment->load(['order.store:id,user_id,name,slug', 'order.store.owner:id,name,email', 'order.lines', 'lines.orderLine']);

        return Inertia::render('Admin/ShipmentDetail', ['shipment' => $shipment]);
    }

    public function update(Request $request, Shipment $shipment): RedirectResponse
    {
        app(AccessService::class)->platform('stores');
        $data = $request->validate(['carrier' => ['required', 'string', 'max:100'], 'tracking_number' => ['required', 'string', 'max:200']]);
        DB::transaction(function () use ($shipment, $data): void {
            $order = Order::whereKey($shipment->order_id)->lockForUpdate()->firstOrFail();
            $shipment = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            if (! in_array($shipment->status, ['shipped', 'delivered'], true)) {
                throw ValidationException::withMessages(['tracking_number' => 'This shipment cannot be edited.']);
            }
            $old = $shipment->only(['carrier', 'tracking_number']);
            if ($old === $data) {
                return;
            }
            $shipment->update($data);
            app(CommerceService::class)->event($order, 'shipment_tracking_updated', $data['carrier'].' · '.$data['tracking_number']);
            app(AccessService::class)->audit($order->store, 'shipment.tracking.updated', (string) $shipment->id, ['before' => $old, 'after' => $data]);
        }, 3);

        return back()->with('success', 'Tracking updated.');
    }

    public function deliver(Shipment $shipment): RedirectResponse
    {
        app(AccessService::class)->platform('stores');
        DB::transaction(function () use ($shipment): void {
            $order = Order::whereKey($shipment->order_id)->lockForUpdate()->firstOrFail();
            $shipment = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            if ($shipment->status !== 'shipped') {
                throw ValidationException::withMessages(['status' => 'Only shipped parcels can be marked delivered.']);
            }
            $shipment->update(['status' => 'delivered', 'delivered_at' => now()]);
            app(CommerceService::class)->event($order, 'shipment_delivered', $shipment->carrier.' · '.$shipment->tracking_number);
            app(AccessService::class)->audit($order->store, 'shipment.delivered', (string) $shipment->id);
        }, 3);

        return back()->with('success', 'Shipment marked delivered.');
    }
}
