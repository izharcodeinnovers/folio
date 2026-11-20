<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\SupportTicket;
use App\Services\CommerceService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('validates scoped category CRUD and prevents category cycles', function () {
    $f = commerceFixture();
    $this->actingAs($f['user']);
    $url = route('vendor.resources.index', [$f['store'], 'categories']);
    $this->post($url, ['name' => 'Parent', 'slug' => 'parent', 'parent_id' => null, 'active' => true])->assertSessionHasNoErrors();
    $parent = Category::where('slug', 'parent')->firstOrFail();
    expect($parent->parent_id)->toBeNull();
    $this->post($url, ['name' => 'Invalid', 'slug' => 'invalid', 'parent_id' => 0, 'active' => true])->assertSessionHasErrors('parent_id');
    $this->assertDatabaseMissing('categories', ['store_id' => $f['store']->id, 'slug' => 'invalid']);
    $this->post($url, ['name' => 'Child', 'slug' => 'child', 'parent_id' => $parent->id, 'active' => true])->assertSessionHasNoErrors();
    $child = Category::where('slug', 'child')->firstOrFail();
    $this->patch($url.'/'.$parent->id, ['name' => 'Parent', 'slug' => 'parent', 'parent_id' => $child->id, 'active' => true])->assertSessionHasErrors('parent_id');
    $this->delete($url.'/'.$parent->id)->assertSessionHasErrors('delete');
    $this->delete($url.'/'.$child->id)->assertSessionHasNoErrors();
    $this->assertModelMissing($child);
});

it('never exposes internal support notes to customers or vendor support clients', function () {
    $f = commerceFixture();
    $customer = Customer::factory()->create(['store_id' => $f['store']->id]);
    $ticket = SupportTicket::create(['store_id' => $f['store']->id, 'tenant_id' => $f['store']->tenant_id, 'customer_id' => $customer->id, 'subject' => 'Delivery question', 'body' => 'Where is my order?']);
    $this->actingAs($f['user'])->post(route('vendor.support.reply', [$f['store'], $ticket]), ['body' => 'Private staff note', 'internal' => true, 'status' => 'in_progress'])->assertSessionHasNoErrors();
    $this->actingAs($customer, 'customer')->get(route('customer.account', $f['store']->slug))->assertInertia(fn (Assert $page) => $page->has('tickets.0.messages', 0));
    $this->assertDatabaseHas('support_messages', ['support_ticket_id' => $ticket->id, 'internal' => true]);
});

it('receives partial purchase quantities and rejects excess receiving', function () {
    $f = commerceFixture();
    $supplier = Supplier::create(['store_id' => $f['store']->id, 'name' => 'Supplier', 'active' => true]);
    $this->actingAs($f['user'])->post(route('vendor.procurement.store', $f['store']), ['number' => 'PO-1', 'supplier_id' => $supplier->id, 'lines' => [['product_variant_id' => $f['variant']->id, 'quantity' => 10, 'unit_cost_minor' => 500]]])->assertSessionHasNoErrors();
    $po = PurchaseOrder::firstOrFail();
    $line = $po->lines->first();
    $this->post(route('vendor.procurement.receive', [$f['store'], $po]), ['reference' => 'RECEIPT-1', 'lines' => [['id' => $line->id, 'quantity' => 4]]])->assertSessionHasNoErrors();
    expect($f['variant']->fresh()->on_hand)->toBe(9);
    expect($po->fresh()->status)->toBe('partial');
    $this->post(route('vendor.procurement.receive', [$f['store'], $po]), ['reference' => 'RECEIPT-2', 'lines' => [['id' => $line->id, 'quantity' => 7]]])->assertSessionHasErrors('lines');
    expect($f['variant']->fresh()->on_hand)->toBe(9);
});

it('dry runs CSV imports and imports validated draft products atomically', function () {
    $f = commerceFixture();
    $this->actingAs($f['user']);
    $csv = "name,slug,sku,price_minor,weight_grams,stock,description\nImported,imported,IMPORT-1,1000,500,3,Description\n";
    $this->post(route('vendor.catalog.import', $f['store']), ['file' => UploadedFile::fake()->createWithContent('catalog.csv', $csv), 'dry_run' => true])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('products', 1);
    $this->post(route('vendor.catalog.import', $f['store']), ['file' => UploadedFile::fake()->createWithContent('catalog.csv', $csv), 'dry_run' => false])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('products', ['slug' => 'imported', 'status' => 'draft']);
    $this->assertDatabaseHas('product_variants', ['sku' => 'IMPORT-1', 'on_hand' => 3]);
});

it('rejects reuse and cross-store use of customer password recovery tokens', function () {
    $f = commerceFixture();
    $customer = Customer::factory()->create(['store_id' => $f['store']->id]);
    $token = 'one-time-token';
    DB::table('customer_recovery_tokens')->insert(['customer_id' => $customer->id, 'purpose' => 'reset', 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHour(), 'created_at' => now(), 'updated_at' => now()]);
    $data = ['password' => 'ChangedPassword123', 'password_confirmation' => 'ChangedPassword123'];
    $other = Store::factory()->create();
    $this->post(route('customer.reset.store', [$other->slug, $token]), $data)->assertNotFound();
    $this->post(route('customer.reset.store', [$f['store']->slug, $token]), $data)->assertSessionHasNoErrors()->assertRedirect(route('customer.login', $f['store']->slug));
    $this->post(route('customer.reset.store', [$f['store']->slug, $token]), $data)->assertSessionHasErrors('password');
});

it('keeps recovery responses generic while queueing mail for known accounts', function () {
    $f = commerceFixture();
    $customer = Customer::factory()->create(['store_id' => $f['store']->id]);
    $this->post(route('customer.forgot.store', $f['store']->slug), ['email' => $customer->email])->assertSessionHas('success');
    $this->post(route('customer.forgot.store', $f['store']->slug), ['email' => 'unknown@example.test'])->assertSessionHas('success');
    $this->assertDatabaseCount('notification_deliveries', 1);
});

it('serves token scoped API resources without private digital file paths', function () {
    $f = commerceFixture();
    $f['product']->update(['digital_path' => 'private/secret.zip']);
    $token = $f['user']->createToken('test', ['store:'.$f['store']->id.':products.read'])->plainTextToken;
    $this->withToken($token)->getJson('/api/v1/stores/'.$f['store']->id.'/products')->assertOk()->assertJsonPath('data.0.name', $f['product']->name)->assertJsonMissingPath('data.0.digital_path');
    $this->withToken($token)->getJson('/api/v1/stores/'.$f['store']->id.'/orders')->assertForbidden();
    $other = Store::factory()->create();
    $this->withToken($token)->getJson('/api/v1/stores/'.$other->id.'/products')->assertNotFound();
});

it('requires a verified payment and enforces digital download counts', function () {
    Storage::fake('local');
    Storage::disk('local')->put('digital/book.pdf', 'private-file');
    $f = commerceFixture();
    $f['product']->update(['type' => 'digital', 'digital_path' => 'digital/book.pdf']);
    [$cart, $quote, $data] = commerceQuote($f);
    $service = app(CommerceService::class);
    $order = $service->place($f['store'], $cart, $data, null, 'proof');
    $line = $order->lines->first();
    $url = route('shop.download', [$f['store']->slug, $order->number, $line]);
    $this->withSession(['order_'.$order->id => 'proof'])->get($url)->assertNotFound();
    $service->settle($order, 'BANK-123');
    $line->update(['download_limit' => 1]);
    $this->get($url)->assertDownload();
    $this->get($url)->assertForbidden();
    $this->assertDatabaseCount('download_events', 1);
});

it('completes the browser-facing guest cart quote and checkout workflow without trusting client totals', function () {
    $f = commerceFixture();
    $this->post(route('shop.cart.store', $f['store']->slug), ['product_variant_id' => $f['variant']->id, 'quantity' => 2])->assertSessionHasNoErrors();
    $this->post(route('shop.quotes', $f['store']->slug), ['country' => 'US', 'shipping_method_id' => $f['shipping']->id])->assertSessionHasNoErrors();
    $quote = session('quote_'.$f['store']->id);
    $data = ['quote_token' => $quote['token'], 'idempotency_key' => fake()->uuid(), 'name' => 'Customer', 'email' => 'customer@example.test', 'payment_method' => 'offline', 'address' => ['line1' => 'Main Street 1', 'city' => 'City', 'postal_code' => '10000', 'country' => 'US'], 'total_minor' => 1, 'payment_status' => 'paid'];
    $this->post(route('shop.place', $f['store']->slug), $data)->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('orders', ['total_minor' => 2400, 'payment_status' => 'pending']);
});
