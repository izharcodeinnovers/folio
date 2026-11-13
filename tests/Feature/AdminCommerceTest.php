<?php

use App\Models\Customer;
use App\Models\PlatformAdmin;
use App\Services\CommerceService;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
});

function adminCommerceAccount(): PlatformAdmin
{
    return PlatformAdmin::create(['name' => 'Operator', 'email' => 'operator@example.test', 'password' => 'SecretPassword123!', 'role' => 'admin', 'permissions' => [], 'active' => true]);
}

function adminCommerceOrder(): array
{
    $fixture = commerceFixture();
    [$cart, $quote, $data] = commerceQuote($fixture);
    $order = app(CommerceService::class)->place($fixture['store'], $cart, $data, null, fake()->uuid());

    return $fixture + ['order' => $order];
}

it('lists and filters orders from every vendor with store and owner context', function () {
    $first = adminCommerceOrder();
    $second = adminCommerceOrder();
    $this->actingAs(adminCommerceAccount(), 'platform');

    $this->get(route('admin.orders.index'))->assertInertia(fn (Assert $page) => $page->component('Admin/Orders')->has('orders.data', 2));
    $this->get(route('admin.orders.index', ['search' => $first['order']->number]))->assertInertia(fn (Assert $page) => $page->has('orders.data', 1)->where('orders.data.0.id', $first['order']->id)->where('orders.data.0.store.owner.email', $first['user']->email));
    $this->get(route('admin.orders.index', ['store_id' => $second['store']->id, 'payment_status' => 'pending']))->assertInertia(fn (Assert $page) => $page->has('orders.data', 1)->where('orders.data.0.id', $second['order']->id));
    $this->get(route('admin.orders.index', ['status' => 'bogus']))->assertSessionHasErrors('status');
});

it('shows complete order and shipment details across stores without private order tokens', function () {
    $first = adminCommerceOrder();
    $second = adminCommerceOrder();
    $commerce = app(CommerceService::class);
    $commerce->settle($first['order'], 'BANK-123');
    $shipment = $commerce->ship($first['order'], ['carrier' => 'Parcel Post', 'tracking_number' => 'TRACK-123', 'lines' => [['id' => $first['order']->lines()->firstOrFail()->id, 'quantity' => 1]]]);
    $this->actingAs(adminCommerceAccount(), 'platform');

    $this->get(route('admin.orders.show', $first['order']))->assertInertia(fn (Assert $page) => $page->component('Admin/OrderDetail')->where('order.store.owner.email', $first['user']->email)->has('order.lines', 1)->has('order.payments', 1)->has('order.events', 3)->has('order.shipments', 1)->missing('order.access_token_hash')->missing('order.payments.0.receipt_path'));
    $this->get(route('admin.shipments.index'))->assertInertia(fn (Assert $page) => $page->component('Admin/Shipments')->has('shipments.data', 1)->where('shipments.data.0.order.store.owner.email', $first['user']->email));
    $this->get(route('admin.shipments.index', ['store_id' => $second['store']->id]))->assertInertia(fn (Assert $page) => $page->has('shipments.data', 0));
    $this->get(route('admin.shipments.show', $shipment))->assertInertia(fn (Assert $page) => $page->component('Admin/ShipmentDetail')->where('shipment.order.id', $first['order']->id)->where('shipment.lines.0.order_line.name', $first['product']->name));
});

it('lets an admin confirm payment, ship, update tracking, and deliver with audit attribution', function () {
    $fixture = adminCommerceOrder();
    $order = $fixture['order'];
    $this->actingAs(adminCommerceAccount(), 'platform');

    $this->post(route('admin.orders.action', [$order, 'settle']), ['reference' => 'BANK-123'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'paid']);
    $this->post(route('admin.orders.action', [$order, 'ship']), ['carrier' => 'Parcel Post', 'tracking_number' => 'TRACK-123', 'lines' => [['id' => $order->lines()->firstOrFail()->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
    $shipment = $order->shipments()->firstOrFail();
    $this->assertDatabaseHas('shipments', ['id' => $shipment->id, 'status' => 'shipped']);
    $this->patch(route('admin.shipments.update', $shipment), ['carrier' => 'Fast Parcel', 'tracking_number' => 'TRACK-456'])->assertSessionHasNoErrors();
    $this->post(route('admin.shipments.deliver', $shipment))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('shipments', ['id' => $shipment->id, 'carrier' => 'Fast Parcel', 'tracking_number' => 'TRACK-456', 'status' => 'delivered']);
    expect($shipment->fresh()->delivered_at)->not->toBeNull();
    expect($fixture['variant']->fresh()->on_hand)->toBe(4);
    $this->assertDatabaseHas('order_status_events', ['order_id' => $order->id, 'action' => 'shipment_delivered', 'actor' => 'platform:operator@example.test']);
    $this->assertDatabaseHas('audit_logs', ['store_id' => $fixture['store']->id, 'action' => 'shipment.delivered', 'actor' => 'platform:operator@example.test']);
});

it('enforces shipment state and tracking validation without recording a second delivery', function () {
    $fixture = adminCommerceOrder();
    $commerce = app(CommerceService::class);
    $commerce->settle($fixture['order'], 'BANK-123');
    $shipment = $commerce->ship($fixture['order'], ['carrier' => 'Parcel Post', 'tracking_number' => 'TRACK-123', 'lines' => [['id' => $fixture['order']->lines()->firstOrFail()->id, 'quantity' => 1]]]);
    $this->actingAs(adminCommerceAccount(), 'platform');

    $this->patch(route('admin.shipments.update', $shipment), ['carrier' => '', 'tracking_number' => ''])->assertSessionHasErrors(['carrier', 'tracking_number']);
    $this->post(route('admin.shipments.deliver', $shipment))->assertSessionHasNoErrors();
    $deliveredAt = $shipment->fresh()->delivered_at;
    $this->post(route('admin.shipments.deliver', $shipment))->assertSessionHasErrors('status');

    expect($shipment->fresh()->delivered_at->equalTo($deliveredAt))->toBeTrue();
    expect($fixture['order']->events()->where('action', 'shipment_delivered')->count())->toBe(1);
    $this->assertDatabaseHas('shipments', ['id' => $shipment->id, 'carrier' => 'Parcel Post', 'tracking_number' => 'TRACK-123']);
});

it('uses the same order, return, and refund rules for platform admins', function () {
    $fixture = adminCommerceOrder();
    $order = $fixture['order'];
    $commerce = app(CommerceService::class);
    $this->actingAs(adminCommerceAccount(), 'platform');
    $this->post(route('admin.orders.action', [$order, 'refund']), ['amount_minor' => 100, 'reason' => 'Too early'])->assertNotFound();
    $this->post(route('admin.orders.action', [$order, 'settle']), ['reference' => 'BANK-123'])->assertSessionHasNoErrors();
    $this->post(route('admin.orders.action', [$order, 'ship']), ['carrier' => 'Parcel Post', 'tracking_number' => 'TRACK-123', 'lines' => [['id' => $order->lines()->firstOrFail()->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
    $return = $commerce->requestReturn($order->fresh(), ['reason' => 'Incorrect size', 'lines' => [['id' => $order->lines()->firstOrFail()->id, 'quantity' => 1]]]);
    $this->patch(route('admin.returns.update', $return), ['status' => 'resolved', 'resolution' => 'Checked', 'restock' => true])->assertSessionHasErrors('status');
    $this->patch(route('admin.returns.update', $return), ['status' => 'approved', 'resolution' => 'Accepted', 'restock' => false])->assertSessionHasNoErrors();
    $this->patch(route('admin.returns.update', $return), ['status' => 'received', 'resolution' => 'Received', 'restock' => false])->assertSessionHasNoErrors();
    $this->patch(route('admin.returns.update', $return), ['status' => 'resolved', 'resolution' => 'Inspected', 'restock' => true])->assertSessionHasNoErrors();
    expect($fixture['variant']->fresh()->on_hand)->toBe(5);
    $this->assertDatabaseHas('inventory_movements', ['product_variant_id' => $fixture['variant']->id, 'reason' => 'Inspected return '.$return->id, 'actor_id' => null]);
    $this->post(route('admin.orders.action', [$order, 'refund']), ['amount_minor' => 500, 'reason' => 'Courtesy refund'])->assertSessionHasNoErrors();
    $refund = $order->refunds()->firstOrFail();
    $this->patch(route('admin.refunds.update', $refund), ['status' => 'succeeded', 'reference' => 'REFUND-123'])->assertSessionHasNoErrors();
    $this->patch(route('admin.refunds.update', $refund), ['status' => 'rejected', 'reference' => 'AGAIN-123'])->assertSessionHasErrors('status');
    $this->assertDatabaseHas('refunds', ['id' => $refund->id, 'status' => 'succeeded']);
    $this->assertDatabaseHas('audit_logs', ['store_id' => $fixture['store']->id, 'action' => 'order.return.resolved']);
});

it('cancels an eligible vendor order and rejects vendor, customer, and guest access to admin commerce', function () {
    $fixture = adminCommerceOrder();
    $url = route('admin.orders.show', $fixture['order']);
    $shipmentUrl = route('admin.shipments.index');

    $this->get($url)->assertRedirect(route('admin.login'));
    $this->get($shipmentUrl)->assertRedirect(route('admin.login'));
    $this->actingAs($fixture['user'], 'web')->get($url)->assertRedirect(route('admin.login'));
    $this->post(route('admin.orders.action', [$fixture['order'], 'cancel']), ['reason' => 'Not authorized'])->assertRedirect(route('admin.login'));
    $customer = Customer::factory()->create(['store_id' => $fixture['store']->id]);
    $this->actingAs($customer, 'customer')->get($shipmentUrl)->assertRedirect(route('admin.login'));

    $this->actingAs(adminCommerceAccount(), 'platform')->post(route('admin.orders.action', [$fixture['order'], 'cancel']), ['reason' => 'Customer requested'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('orders', ['id' => $fixture['order']->id, 'status' => 'cancelled']);
    expect($fixture['variant']->fresh()->reserved)->toBe(0);
});
