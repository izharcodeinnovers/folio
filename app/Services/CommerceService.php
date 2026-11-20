<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CheckoutQuote;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OutboxMessage;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\Store;
use App\Models\TaxRate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommerceService
{
    private function require(bool $condition, string $message, string $field = 'order'): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    public function quote(Store $store, Cart $cart, array $input): CheckoutQuote
    {
        $this->require(app(StoreFeatures::class)->enabled($store, 'orders'), 'Ordering is disabled for this store type.');

        return DB::transaction(function () use ($store, $cart, $input) {
            $cart = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $this->require($cart->store_id === $store->id && $cart->expires_at->isFuture(), 'Your cart has expired.');
            $lines = $cart->lines()->with(['variant.product', 'product'])->orderBy('id')->get();
            $this->require($lines->isNotEmpty(), 'Add products to your cart.');
            $subtotal = 0;
            $physicalQuantity = 0;
            $grams = 0;
            $missingWeight = false;
            $snapshots = [];
            foreach ($lines as $line) {
                $variant = $line->variant;
                $product = $variant?->product ?? $line->product;
                $this->require($product && $product->store_id === $store->id && $product->status === 'published', 'An item is no longer available.');
                $this->require($variant ? ($variant->store_id === $store->id && $variant->active) : in_array($product->type, ['simple', 'downloadable', 'virtual'], true), 'An item is no longer available.');
                $this->require($product->type !== 'downloadable' || (bool) $product->digital_path, 'A download is no longer available.');
                $this->require(in_array($product->type, ['downloadable', 'virtual'], true) || ($variant ? $variant->on_hand - $variant->reserved : $product->on_hand - $product->reserved) >= $line->quantity, "Insufficient stock for {$product->name}.");
                $price = $variant?->price_minor ?? $product->price_minor;
                $this->require($price !== null, 'An item is no longer available.');
                $subtotal += $price * $line->quantity;
                if (in_array($product->type, ['physical', 'configurable', 'simple'], true)) {
                    $physicalQuantity += $line->quantity;
                    $weight = $variant?->weight_grams ?? $product->weight_grams;
                    $grams += ($weight ?? 0) * $line->quantity;
                    $missingWeight = $missingWeight || ! $weight;
                }
                $snapshots[] = ['product_variant_id' => $variant?->id, 'product_id' => $variant ? null : $product->id, 'name' => $product->name, 'sku' => $variant?->sku ?? $product->sku, 'quantity' => $line->quantity, 'price_minor' => $price, 'type' => $product->type, 'options' => $variant?->options, 'digital_path' => $product->digital_path];
            }
            $discount = 0;
            $coupon = null;
            if (! empty($input['coupon'])) {
                $coupon = Coupon::where('store_id', $store->id)->where('code', strtoupper($input['coupon']))->where('active', true)->lockForUpdate()->first();
                $this->require($coupon && (! $coupon->starts_at || $coupon->starts_at->lte(now())) && (! $coupon->ends_at || $coupon->ends_at->gt(now())), 'This coupon is unavailable.', 'coupon');
                $this->require($subtotal >= $coupon->minimum_minor && ($coupon->usage_limit === null || $coupon->used < $coupon->usage_limit), 'Coupon minimum spend or usage limit not met.', 'coupon');
                $discount = min($subtotal, $coupon->type === 'percent' ? intdiv($subtotal * $coupon->value + 5000, 10000) : $coupon->value);
            }
            $shipping = 0;
            $method = null;
            if ($physicalQuantity > 0) {
                $method = ShippingMethod::where('store_id', $store->id)->where('active', true)->find($input['shipping_method_id'] ?? 0);
                $this->require((bool) $method, 'Choose an available shipping method.', 'shipping_method_id');
                $countries = array_filter(array_map('trim', explode(',', strtoupper($method->countries ?? ''))));
                $this->require(! $countries || in_array(strtoupper($input['country']), $countries, true), 'This shipping method does not deliver to your country.', 'shipping_method_id');
                $this->require($method->charge_type !== 'per_kg' || ! $missingWeight, 'A product has no shipping weight. Contact the store.');
                $shipping = match ($method->charge_type) {
                    'per_unit' => $method->rate_minor * $physicalQuantity,
                    'per_kg' => intdiv($method->rate_minor * $grams + 999, 1000),
                    default => $method->rate_minor,
                };
                if ($method->free_above_minor !== null && $subtotal - $discount >= $method->free_above_minor) {
                    $shipping = 0;
                }
            }
            $tax = 0;
            $includedTax = 0;
            $taxSnapshot = [];
            $rates = TaxRate::where('store_id', $store->id)->where('active', true)->where(fn ($q) => $q->whereNull('country')->orWhere('country', strtoupper($input['country'])))->get();
            foreach ($rates as $rate) {
                $base = $subtotal - $discount + ($rate->shipping_taxable ? $shipping : 0);
                $denominator = $rate->inclusive ? 10000 + $rate->basis_points : 10000;
                $amount = intdiv($base * $rate->basis_points + intdiv($denominator, 2), $denominator);
                if ($rate->inclusive) {
                    $includedTax += $amount;
                } else {
                    $tax += $amount;
                }
                $taxSnapshot[] = ['name' => $rate->name, 'basis_points' => $rate->basis_points, 'inclusive' => $rate->inclusive, 'amount_minor' => $amount];
            }
            $total = $subtotal - $discount + $shipping + $tax;
            $this->require($total >= ($store->settings['minimum_order_minor'] ?? 0), 'The store minimum order value has not been met.');

            return CheckoutQuote::create(['store_id' => $store->id, 'cart_id' => $cart->id, 'cart_revision' => $cart->revision, 'token' => (string) Str::uuid(), 'expires_at' => now()->addMinutes(15), 'snapshot' => [
                'lines' => $snapshots, 'currency' => $store->currency, 'subtotal_minor' => $subtotal, 'discount_minor' => $discount, 'shipping_minor' => $shipping, 'tax_minor' => $tax, 'included_tax_minor' => $includedTax, 'total_minor' => $total, 'coupon_id' => $coupon?->id, 'shipping_method_id' => $method?->id, 'shipping_name' => $method?->name, 'physical_quantity' => $physicalQuantity, 'weight_grams' => $grams, 'country' => strtoupper($input['country']), 'taxes' => $taxSnapshot,
            ]]);
        }, 3);
    }

    public function place(Store $store, Cart $cart, array $data, ?int $customerId, string $accessToken): Order
    {
        $this->require(app(StoreFeatures::class)->enabled($store, 'orders'), 'Ordering is disabled for this store type.');

        return DB::transaction(function () use ($store, $cart, $data, $customerId, $accessToken) {
            Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $this->require($store->fresh()->status === 'published' && $store->tenant->status === 'active', 'This store cannot accept orders.');
            $this->require($customerId === null || Customer::whereKey($customerId)->where('store_id', $store->id)->where('status', 'active')->exists(), 'This customer does not belong to the store.');
            $hash = hash('sha256', json_encode([$cart->id, $customerId, $data]));
            $existing = Order::where('store_id', $store->id)->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                $this->require(hash_equals($existing->request_hash, $hash), 'This request key was already used with different details.');

                return $existing;
            }
            app(EntitlementService::class)->check($store, 'orders', $store->orders()->where('created_at', '>=', now()->startOfMonth())->count());
            $cart = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $quote = CheckoutQuote::where('store_id', $store->id)->where('cart_id', $cart->id)->where('token', $data['quote_token'])->lockForUpdate()->firstOrFail();
            $this->require($quote->expires_at->isFuture() && $quote->cart_revision === $cart->revision, 'Your quote expired or the cart changed. Refresh your quote.');
            $this->require(! Order::where('checkout_quote_id', $quote->id)->exists(), 'This quote has already been ordered.');
            $s = $quote->snapshot;
            $this->require($s['currency'] === $store->currency && $s['country'] === strtoupper($data['address']['country']), 'Your destination or currency changed. Refresh your quote.');
            if ($s['coupon_id']) {
                $coupon = Coupon::where('store_id', $store->id)->lockForUpdate()->findOrFail($s['coupon_id']);
                $this->require($coupon->active && (! $coupon->ends_at || $coupon->ends_at->isFuture()) && ($coupon->usage_limit === null || $coupon->used < $coupon->usage_limit), 'Coupon has expired or reached its limit.');
                $coupon->increment('used');
            }
            $this->require(in_array($data['payment_method'], $store->settings['payment_methods'] ?? ['offline', 'cod'], true), 'This payment method is unavailable.');
            $order = Order::create(['store_id' => $store->id, 'customer_id' => $customerId, 'checkout_quote_id' => $quote->id, 'coupon_id' => $s['coupon_id'], 'number' => 'ORD-'.Str::upper(Str::random(12)), 'access_token_hash' => hash('sha256', $accessToken), 'idempotency_key' => $data['idempotency_key'], 'request_hash' => $hash, 'email' => $data['email'], 'customer_name' => $data['name'], 'address' => $data['address'], 'currency' => $s['currency'], 'subtotal_minor' => $s['subtotal_minor'], 'discount_minor' => $s['discount_minor'], 'shipping_minor' => $s['shipping_minor'], 'tax_minor' => $s['tax_minor'], 'total_minor' => $s['total_minor'], 'pricing_snapshot' => collect($s)->except('lines')->all(), 'payment_method' => $data['payment_method'], 'status' => $data['payment_method'] === 'cod' ? 'confirmed' : 'pending_payment', 'reservation_expires_at' => now()->addHours($data['payment_method'] === 'cod' ? 168 : 24)]);
            foreach ($s['lines'] as $line) {
                if ($line['product_variant_id']) {
                    $variant = ProductVariant::where('store_id', $store->id)->lockForUpdate()->findOrFail($line['product_variant_id']);
                    $this->require($variant->active && $variant->product?->status === 'published' && $variant->price_minor === $line['price_minor'], 'An item changed. Refresh your quote.');
                    $this->require($variant->on_hand - $variant->reserved >= $line['quantity'], "Insufficient stock for {$line['name']}.");
                    $variant->increment('reserved', $line['quantity']);
                } else {
                    $product = Product::where('store_id', $store->id)->lockForUpdate()->findOrFail($line['product_id']);
                    $this->require($product->status === 'published' && in_array($product->type, ['simple', 'downloadable', 'virtual'], true) && $product->price_minor === $line['price_minor'], 'An item changed. Refresh your quote.');
                    if ($product->type === 'simple') {
                        $this->require($product->on_hand - $product->reserved >= $line['quantity'], "Insufficient stock for {$line['name']}.");
                        $product->increment('reserved', $line['quantity']);
                    }
                }
                $order->lines()->create($line + ['download_limit' => 10, 'download_expires_at' => now()->addDays(365)]);
            }
            $order->payments()->create(['method' => $data['payment_method'], 'amount_minor' => $order->total_minor, 'currency' => $order->currency]);
            $this->event($order, 'placed', 'Order placed; payment awaiting confirmation.');
            $cart->lines()->delete();
            $cart->increment('revision');
            OutboxMessage::create(['event_key' => "order:{$order->id}:placed", 'type' => 'order.placed', 'payload' => ['order_id' => $order->id]]);

            return $order;
        }, 3);
    }

    public function settle(Order $order, string $reference): void
    {
        DB::transaction(function () use ($order, $reference) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->payment_status === 'paid') {
                return;
            }
            $this->require($order->status !== 'cancelled', 'Cancelled orders cannot be marked paid; reconcile the payment manually.');
            $payment = $order->payments()->lockForUpdate()->firstOrFail();
            $payment->update(['status' => 'captured', 'reference' => $reference, 'captured_at' => now()]);
            $delivered = $order->lines()->whereIn('type', ['downloadable', 'virtual'])->whereColumn('fulfilled_quantity', '<', 'quantity')->update(['fulfilled_quantity' => DB::raw('quantity')]);
            $remaining = $order->lines()->whereColumn('fulfilled_quantity', '<', 'quantity')->exists();
            $fulfillmentStatus = $remaining ? ($delivered ? 'partial' : $order->fulfillment_status) : 'fulfilled';
            $order->update(['payment_status' => 'paid', 'paid_at' => now(), 'fulfillment_status' => $fulfillmentStatus, 'status' => $remaining ? 'confirmed' : 'completed', 'reservation_expires_at' => null]);
            $this->event($order, 'payment_captured', 'Payment confirmed: '.$reference);
            OutboxMessage::firstOrCreate(['event_key' => "order:{$order->id}:paid"], ['type' => 'order.paid', 'payload' => ['order_id' => $order->id]]);
        }, 3);
    }

    public function cancel(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'cancelled') {
                return;
            }
            $this->require($order->payment_status !== 'paid' && $order->fulfillment_status === 'unfulfilled', 'Only unpaid, unfulfilled orders can be cancelled.');
            foreach ($order->lines()->orderBy('id')->get() as $line) {
                if ($line->product_variant_id) {
                    ProductVariant::whereKey($line->product_variant_id)->lockForUpdate()->firstOrFail()->decrement('reserved', $line->quantity);
                } elseif ($line->type === 'simple') {
                    Product::withTrashed()->whereKey($line->product_id)->lockForUpdate()->firstOrFail()->decrement('reserved', $line->quantity);
                }
            }
            if ($order->coupon_id) {
                Coupon::whereKey($order->coupon_id)->decrement('used');
            }
            $order->update(['status' => 'cancelled', 'reservation_expires_at' => null]);
            $order->payments()->where('status', 'pending')->update(['status' => 'cancelled']);
            $this->event($order, 'cancelled', $reason);
        }, 3);
    }

    public function adjust(ProductVariant $variant, int $quantity, string $reason, ?int $actorId): void
    {
        DB::transaction(function () use ($variant, $quantity, $reason, $actorId) {
            $variant = ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();
            $this->require($variant->on_hand + $quantity >= $variant->reserved, 'Adjustment would reduce stock below reserved quantity.', 'quantity');
            $variant->increment('on_hand', $quantity);
            InventoryMovement::create(['store_id' => $variant->store_id, 'product_variant_id' => $variant->id, 'actor_id' => $actorId, 'quantity' => $quantity, 'reason' => $reason, 'operation_key' => (string) Str::uuid()]);
        }, 3);
    }

    public function adjustProduct(Product $product, int $quantity, string $reason, ?int $actorId): void
    {
        DB::transaction(function () use ($product, $quantity, $reason, $actorId): void {
            $product = Product::withTrashed()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $hasHistoricalSimpleOrders = $product->directOrderLines()->where('type', 'simple')->exists();
            $this->require(($product->type === 'simple' || $hasHistoricalSimpleOrders) && $product->on_hand + $quantity >= $product->reserved, 'Adjustment would reduce stock below reserved quantity.', 'quantity');
            $product->increment('on_hand', $quantity);
            InventoryMovement::create(['store_id' => $product->store_id, 'product_id' => $product->id, 'actor_id' => $actorId, 'quantity' => $quantity, 'reason' => $reason, 'operation_key' => (string) Str::uuid()]);
        }, 3);
    }

    public function ship(Order $order, array $data): Shipment
    {
        return DB::transaction(function () use ($order, $data) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->require(! in_array($order->status, ['cancelled', 'completed'], true) && ($order->payment_status === 'paid' || $order->payment_method === 'cod'), 'This order is not ready for fulfillment.');
            $shipment = $order->shipments()->create(['carrier' => $data['carrier'], 'tracking_number' => $data['tracking_number'], 'shipped_at' => now()]);
            $count = 0;
            foreach (collect($data['lines'])->sortBy('id') as $selection) {
                $line = $order->lines()->lockForUpdate()->findOrFail($selection['id']);
                $quantity = (int) $selection['quantity'];
                if ($quantity === 0) {
                    continue;
                }
                $this->require($quantity > 0 && $quantity <= $line->quantity - $line->fulfilled_quantity, 'Shipment quantity exceeds the remaining order quantity.');
                if ($line->product_variant_id) {
                    $variant = ProductVariant::whereKey($line->product_variant_id)->lockForUpdate()->firstOrFail();
                    $this->require($variant->reserved >= $quantity && $variant->on_hand >= $quantity, 'Reserved stock is unavailable.');
                    $variant->decrement('reserved', $quantity);
                    $variant->decrement('on_hand', $quantity);
                    $movement = ['product_variant_id' => $variant->id];
                } else {
                    $product = Product::withTrashed()->whereKey($line->product_id)->lockForUpdate()->firstOrFail();
                    $this->require($line->type === 'simple' && $product->reserved >= $quantity && $product->on_hand >= $quantity, 'Reserved stock is unavailable.');
                    $product->decrement('reserved', $quantity);
                    $product->decrement('on_hand', $quantity);
                    $movement = ['product_id' => $product->id];
                }
                $line->increment('fulfilled_quantity', $quantity);
                $shipment->lines()->create(['order_line_id' => $line->id, 'quantity' => $quantity]);
                InventoryMovement::create($movement + ['store_id' => $order->store_id, 'quantity' => -$quantity, 'reason' => 'Shipment '.$order->number, 'operation_key' => "shipment:{$shipment->id}:line:{$line->id}"]);
                $count++;
            }
            $this->require($count > 0, 'Select at least one item to fulfill.');
            $remaining = $order->lines()->whereColumn('fulfilled_quantity', '<', 'quantity')->exists();
            $order->update(['fulfillment_status' => $remaining ? 'partial' : 'fulfilled', 'status' => ! $remaining && $order->payment_status === 'paid' ? 'completed' : 'processing']);
            $this->event($order, 'shipped', $data['carrier'].' · '.$data['tracking_number']);

            return $shipment;
        }, 3);
    }

    public function requestReturn(Order $order, array $data): ReturnRequest
    {
        return DB::transaction(function () use ($order, $data) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->require($order->payment_status === 'paid', 'Returns require a paid order.');
            $window = $order->store->settings['return_days'] ?? 30;
            $this->require($order->paid_at->addDays($window)->isFuture(), 'The return window has closed.');
            $return = $order->returns()->create(['reason' => $data['reason']]);
            foreach ($data['lines'] as $selection) {
                $line = $order->lines()->lockForUpdate()->findOrFail($selection['id']);
                $pending = DB::table('return_lines')->join('return_requests', 'return_requests.id', '=', 'return_lines.return_request_id')->where('return_lines.order_line_id', $line->id)->whereNotIn('return_requests.status', ['rejected'])->sum('return_lines.quantity');
                $this->require($selection['quantity'] > 0 && $selection['quantity'] <= $line->fulfilled_quantity - $pending, 'Return quantity exceeds eligible items.');
                $return->lines()->create(['order_line_id' => $line->id, 'quantity' => $selection['quantity']]);
            }
            $this->event($order, 'return_requested', $data['reason']);

            return $return;
        }, 3);
    }

    public function refund(Order $order, array $data): Refund
    {
        return DB::transaction(function () use ($order, $data) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $payment = $order->payments()->where('status', 'captured')->lockForUpdate()->firstOrFail();
            $allocated = $order->refunds()->whereNotIn('status', ['failed', 'rejected'])->sum('amount_minor');
            $this->require($data['amount_minor'] > 0 && $allocated + $data['amount_minor'] <= $payment->amount_minor, 'Refund exceeds the remaining captured balance.', 'amount_minor');
            $refund = $order->refunds()->create(['order_payment_id' => $payment->id, 'amount_minor' => $data['amount_minor'], 'reason' => $data['reason']]);
            $this->event($order, 'refund_requested', $data['reason']);

            return $refund;
        }, 3);
    }

    /** @param array{status: string, resolution: string, restock: bool} $data */
    public function resolveReturn(ReturnRequest $return, array $data, ?int $actorId): void
    {
        DB::transaction(function () use ($return, $data, $actorId): void {
            $order = Order::whereKey($return->order_id)->lockForUpdate()->firstOrFail();
            $return = ReturnRequest::whereKey($return->id)->lockForUpdate()->firstOrFail();
            $transitions = ['requested' => ['approved', 'rejected'], 'approved' => ['received'], 'received' => ['resolved']];
            if (! in_array($data['status'], $transitions[$return->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Invalid return state transition.']);
            }
            if ($data['restock'] && $data['status'] !== 'resolved') {
                throw ValidationException::withMessages(['restock' => 'Restock only after receiving and inspecting the return.']);
            }
            if ($data['status'] === 'resolved') {
                foreach ($return->lines as $line) {
                    $orderLine = $order->lines()->findOrFail($line->order_line_id);
                    $orderLine->increment('returned_quantity', $line->quantity);
                    if ($data['restock'] && ! $line->restocked) {
                        $this->require($orderLine->product_variant_id || $orderLine->type === 'simple', 'Virtual and downloadable products have no stock to restore.', 'restock');
                        if ($orderLine->product_variant_id) {
                            $this->adjust(ProductVariant::findOrFail($orderLine->product_variant_id), $line->quantity, 'Inspected return '.$return->id, $actorId);
                        } else {
                            $this->adjustProduct(Product::withTrashed()->findOrFail($orderLine->product_id), $line->quantity, 'Inspected return '.$return->id, $actorId);
                        }
                        $line->update(['restocked' => true]);
                    }
                }
            }
            $return->update(collect($data)->except('restock')->all());
            $this->event($order, 'return.'.$data['status'], $data['resolution']);
        }, 3);
    }

    /** @param array{status: string, reference: string} $data */
    public function resolveRefund(Refund $refund, array $data): void
    {
        DB::transaction(function () use ($refund, $data): void {
            $order = Order::whereKey($refund->order_id)->lockForUpdate()->firstOrFail();
            $refund = Refund::whereKey($refund->id)->lockForUpdate()->firstOrFail();
            if ($refund->status !== 'requested') {
                throw ValidationException::withMessages(['status' => 'This refund has already been resolved.']);
            }
            $refund->update($data);
            $this->event($order, 'refund.'.$data['status'], $data['reference']);
        });
    }

    public function event(Order $order, string $action, string $message): void
    {
        $actor = match (true) {
            request()->is('admin/*') => 'platform:'.(auth('platform')->user()?->email ?? 'system'),
            request()->routeIs('shop.*', 'customer.*') => auth('customer')->user()?->email ?? 'guest',
            default => auth('web')->user()?->email ?? 'system',
        };
        $order->events()->create(['action' => $action, 'message' => $message, 'actor' => $actor]);
    }
}
