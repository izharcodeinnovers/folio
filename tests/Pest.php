<?php

use App\Models\Cart;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CommerceService;
use App\Services\ProvisionTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function commerceFixture(int $stock = 5): array
{
    $user = User::factory()->create();
    $store = app(ProvisionTenant::class)->handle($user, 'Independent Store');
    $store->update(['status' => 'published']);
    $plan = Plan::factory()->create();
    Subscription::create(['tenant_id' => $store->tenant_id, 'plan_id' => $plan->id, 'terms' => $plan->toArray(), 'status' => 'active', 'period_start' => now(), 'period_end' => now()->addMonth()]);
    $product = Product::factory()->create(['store_id' => $store->id]);
    $variant = ProductVariant::create(['store_id' => $store->id, 'product_id' => $product->id, 'name' => 'Default', 'sku' => 'TEST-SKU', 'price_minor' => 1000, 'weight_grams' => 500, 'on_hand' => $stock]);
    $shipping = ShippingMethod::create(['store_id' => $store->id, 'name' => 'Tracked', 'charge_type' => 'per_kg', 'rate_minor' => 400, 'active' => true]);

    return compact('user', 'store', 'plan', 'product', 'variant', 'shipping');
}

function commerceQuote(array $fixture, int $quantity = 1): array
{
    $cart = Cart::create(['store_id' => $fixture['store']->id, 'token_hash' => hash('sha256', fake()->uuid()), 'expires_at' => now()->addDay()]);
    $cart->lines()->create(['product_variant_id' => $fixture['variant']->id, 'quantity' => $quantity]);
    $quote = app(CommerceService::class)->quote($fixture['store'], $cart, ['country' => 'US', 'shipping_method_id' => $fixture['shipping']->id]);
    $data = ['quote_token' => $quote->token, 'idempotency_key' => fake()->uuid(), 'name' => 'A Customer', 'email' => 'buyer@example.test', 'payment_method' => 'offline', 'address' => ['line1' => '1 Example Road', 'city' => 'City', 'postal_code' => '10000', 'country' => 'US']];

    return [$cart, $quote, $data];
}
