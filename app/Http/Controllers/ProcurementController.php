<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\Store;
use App\Models\Supplier;
use App\Services\AccessService;
use App\Services\CommerceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProcurementController extends Controller
{
    public function index(Request $request, Store $store): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'inventory');

        return Inertia::render('Vendor/Procurement', ['store' => $store, 'purchaseOrders' => PurchaseOrder::where('store_id', $store->id)->with(['supplier', 'lines'])->latest()->paginate(15), 'suppliers' => Supplier::where('store_id', $store->id)->where('active', true)->get(['id', 'name']), 'variants' => ProductVariant::where('store_id', $store->id)->where('active', true)->get(['id', 'name', 'sku'])]);
    }

    public function store(Request $request, Store $store): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'inventory');
        $data = $request->validate(['supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('store_id', $store->id)], 'number' => ['required', 'string', 'max:100', Rule::unique('purchase_orders')->where('store_id', $store->id)], 'notes' => 'nullable|string|max:2000', 'lines' => 'required|array|min:1|max:100', 'lines.*.product_variant_id' => ['required', 'distinct', Rule::exists('product_variants', 'id')->where('store_id', $store->id)], 'lines.*.quantity' => 'required|integer|min:1|max:1000000', 'lines.*.unit_cost_minor' => 'required|integer|min:0|max:100000000']);
        DB::transaction(function () use ($data, $store) {
            $order = PurchaseOrder::create(collect($data)->except('lines')->all() + ['store_id' => $store->id, 'status' => 'ordered']);
            $order->lines()->createMany($data['lines']);
            app(AccessService::class)->audit($store, 'purchase_order.created', $order->number);
        });

        return back()->with('success', 'Purchase order created.');
    }

    public function receive(Request $request, Store $store, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'inventory');
        abort_unless($purchaseOrder->store_id === $store->id, 404);
        $data = $request->validate(['lines' => 'required|array|min:1', 'lines.*.id' => 'required|integer|distinct', 'lines.*.quantity' => 'required|integer|min:0|max:1000000', 'reference' => 'required|string|min:3|max:200']);
        DB::transaction(function () use ($purchaseOrder, $data, $request) {
            $order = PurchaseOrder::whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if (! in_array($order->status, ['ordered', 'partial'], true)) {
                throw ValidationException::withMessages(['status' => 'This purchase order cannot receive goods.']);
            }
            $received = 0;
            foreach ($data['lines'] as $selection) {
                $line = $order->lines()->lockForUpdate()->findOrFail($selection['id']);
                if ($selection['quantity'] > $line->quantity - $line->received) {
                    throw ValidationException::withMessages(['lines' => 'Receipt exceeds remaining purchase order quantity.']);
                }
                if ($selection['quantity'] > 0) {
                    app(CommerceService::class)->adjust(ProductVariant::findOrFail($line->product_variant_id), $selection['quantity'], 'Received '.$order->number.' / '.$data['reference'], $request->user()->id);
                    $line->increment('received', $selection['quantity']);
                    $received += $selection['quantity'];
                }
            }
            if (! $received) {
                throw ValidationException::withMessages(['lines' => 'Receive at least one unit.']);
            }
            $order->update(['status' => $order->lines()->whereColumn('received', '<', 'quantity')->exists() ? 'partial' : 'received']);
        }, 3);

        return back()->with('success', 'Goods received and stock ledger updated.');
    }
}
