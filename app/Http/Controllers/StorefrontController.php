<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartLine;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Faq;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Page;
use App\Models\Plan;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\Store;
use App\Services\AccessService;
use App\Services\CommerceService;
use App\Services\PublishedThemeResolver;
use App\Services\SectionDataResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StorefrontController extends Controller
{
    private function customerFor(Request $request, Store $store): ?Customer
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer || $customer->store_id !== $store->id || $customer->status !== 'active') {
            return null;
        }
        $stored = $request->session()->get('password_hash_customer');
        $current = $customer->getAuthPassword();
        if ($stored && ! hash_equals($stored, $current) && ! hash_equals($stored, Auth::guard('customer')->hashPasswordForCookie($current))) {
            Auth::guard('customer')->logoutCurrentDevice();

            return null;
        }

        return $customer;
    }

    public function publicStore(Store $store): void
    {
        abort_unless($store->hasPublicStorefront(), 404);
    }

    public function pricing(): Response
    {
        return Inertia::render('Public/Plans', [
            'plans' => Plan::where('active', true)->orderBy('amount_minor')->get(),
        ]);
    }

    public function landing(Request $request): Response
    {
        return Inertia::render('Public/Home', ['plans' => Plan::where('active', true)->orderBy('amount_minor')->get(), 'stores' => Store::where('status', 'published')->whereHas('tenant', fn ($q) => $q->where('status', 'active'))->latest()->limit(24)->get(['id', 'name', 'slug', 'theme', 'settings']), 'pages' => Page::whereNull('store_id')->where('status', 'published')->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))->get(['id', 'title', 'slug', 'type', 'body'])]);
    }

    public function shop(Request $request, Store $store): Response|RedirectResponse
    {
        $store->loadMissing('storeType');
        if ($store->hasPrelaunchPage()) {
            return Inertia::render('Storefront/ComingSoon', ['store' => [
                'name' => $store->name,
                'slug' => $store->slug,
                'locale' => $store->locale,
                'store_type' => $store->storeType->only(['name', 'slug']),
                'settings' => collect($store->settings ?? [])->only(['tagline', 'about', 'accent', 'support_email', 'phone', 'address'])->all(),
            ]]);
        }
        $this->publicStore($store);
        if ($request->routeIs('shop.home')) {
            if ($request->hasAny(['search', 'category', 'sort', 'page'])) {
                return redirect()->route('shop.products', array_merge(['store' => $store->slug], $request->only(['search', 'category', 'sort', 'page'])));
            }
            $configuration = app(PublishedThemeResolver::class)->configuration($store);
            if ($configuration && ($page = app(SectionDataResolver::class)->page($store, $configuration, '__home__'))) {
                return Inertia::render('Storefront/ThemePage', ['store' => $store, 'content' => $page]);
            }
        }
        $products = $store->products()->visibleOnStorefront()->with(['variants' => fn ($q) => $q->where('active', true), 'category:id,name'])->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search')->substr(0, 120).'%'))->when($request->filled('category'), fn ($q) => $q->whereHas('categories', fn ($categories) => $categories->whereKey($request->integer('category'))));
        $request->string('sort')->toString() === 'name' ? $products->orderBy('name') : $products->latest();

        return Inertia::render('Storefront/Shop', ['store' => $store, 'products' => $products->paginate(12)->withQueryString(), 'categories' => $store->categories()->where('active', true)->get(['id', 'name']), 'filters' => $request->only('search', 'category', 'sort'), 'sections' => Page::where('store_id', $store->id)->where('status', 'published')->where('type', 'hero')->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))->get(['title', 'body'])]);
    }

    public function product(Request $request, Store $store, string $slug): Response
    {
        $this->publicStore($store);
        $product = $store->products()->where('slug', $slug)->visibleOnStorefront()->with(['variants' => fn ($q) => $q->where('active', true), 'reviews' => fn ($q) => $q->where('status', 'approved')])->firstOrFail();

        return Inertia::render('Storefront/Product', ['store' => $store, 'product' => $product]);
    }

    public function cartFor(Request $request, Store $store): Cart
    {
        $sessionKey = 'cart_token_'.$store->id;
        $token = $request->session()->get($sessionKey);
        if ($token) {
            $cart = Cart::where('store_id', $store->id)->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first();
        }
        if (! isset($cart) || ! $cart) {
            $token = Str::random(64);
            $request->session()->put($sessionKey, $token);
            $cart = Cart::create(['store_id' => $store->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(30)]);
        }

        return $cart;
    }

    public function cart(Request $request, Store $store): Response
    {
        $this->publicStore($store);

        return Inertia::render('Storefront/Cart', ['store' => $store, 'cart' => $this->cartFor($request, $store)->load(['lines.variant.product', 'lines.product'])]);
    }

    public function line(Request $request, Store $store, ?CartLine $line = null): RedirectResponse
    {
        $this->publicStore($store);
        $data = $request->validate(['product_variant_id' => 'required_without:product_id|nullable|integer', 'product_id' => 'required_without:product_variant_id|nullable|integer', 'quantity' => 'required|integer|min:1|max:999']);
        $cart = $this->cartFor($request, $store);
        DB::transaction(function () use ($cart, $store, $data, $line) {
            $cart = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            if ($line) {
                abort_unless($line->cart_id === $cart->id, 404);
            }
            $variant = isset($data['product_variant_id'])
                ? ProductVariant::where('store_id', $store->id)->where('active', true)->findOrFail($data['product_variant_id'])
                : null;
            $product = $store->products()->visibleOnStorefront()->findOrFail($data['product_id'] ?? $variant->product_id);
            $requiresVariant = in_array($product->type, ['physical', 'configurable', 'digital'], true);
            abort_if($variant && (! $requiresVariant || $variant->product_id !== $product->id), 404);
            if ($requiresVariant && ! $variant) {
                throw ValidationException::withMessages(['product_variant_id' => 'Choose your variant']);
            }
            if ($product->type === 'downloadable' && ! $product->digital_path) {
                throw ValidationException::withMessages(['product_id' => 'A download is no longer available.']);
            }
            $key = $variant ? ['product_variant_id' => $variant->id] : ['product_id' => $product->id];
            $existing = $cart->lines()->where($key)->first();
            $quantity = $line ? $data['quantity'] : ($existing?->quantity ?? 0) + $data['quantity'];
            abort_if($line && ($line->product_variant_id !== $variant?->id || $line->product_id !== ($variant ? null : $product->id)), 404);
            $available = $variant ? $variant->on_hand - $variant->reserved : $product->on_hand - $product->reserved;
            if ($quantity > 999 || (! in_array($product->type, ['downloadable', 'virtual'], true) && $available < $quantity)) {
                throw ValidationException::withMessages(['quantity' => 'This quantity is not currently available.']);
            }
            $cart->lines()->updateOrCreate($key, ['quantity' => $quantity]);
            $cart->increment('revision');
        }, 3);

        return back()->with('success', 'Cart updated.');
    }

    public function removeLine(Request $request, Store $store, CartLine $line): RedirectResponse
    {
        $this->publicStore($store);
        $cart = $this->cartFor($request, $store);
        abort_unless($line->cart_id === $cart->id, 404);
        DB::transaction(function () use ($cart, $line) {
            Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $line->delete();
            $cart->increment('revision');
        });

        return back()->with('success', 'Item removed.');
    }

    public function checkout(Request $request, Store $store): Response
    {
        $this->publicStore($store);
        $customer = $this->customerFor($request, $store);
        if ($customer?->store_id !== $store->id) {
            $customer = null;
        }
        $quote = $request->session()->get('quote_'.$store->id);

        return Inertia::render('Storefront/Checkout', ['store' => $store, 'cart' => $this->cartFor($request, $store)->load(['lines.variant.product', 'lines.product']), 'customer' => $customer, 'shippingMethods' => ShippingMethod::where('store_id', $store->id)->where('active', true)->get(), 'quote' => $quote, 'idempotencyKey' => $request->session()->get('checkout_key_'.$store->id, (string) Str::uuid())]);
    }

    public function quote(Request $request, Store $store): RedirectResponse
    {
        $this->publicStore($store);
        $data = $request->validate(['country' => 'required|alpha|size:2', 'shipping_method_id' => 'nullable|integer', 'coupon' => 'nullable|string|max:60']);
        $quote = app(CommerceService::class)->quote($store, $this->cartFor($request, $store), $data);
        $snapshot = collect($quote->snapshot)->except('lines')->all();
        $request->session()->put('quote_'.$store->id, $snapshot + ['token' => $quote->token, 'expires_at' => $quote->expires_at->toIso8601String()]);
        $request->session()->put('checkout_key_'.$store->id, (string) Str::uuid());

        return back()->with('success', 'Your total has been calculated. Review it before placing the order.');
    }

    public function place(Request $request, Store $store): RedirectResponse
    {
        $this->publicStore($store);
        $data = $request->validate(['quote_token' => 'required|uuid', 'idempotency_key' => 'required|uuid', 'name' => 'required|string|max:200', 'email' => 'required|email|max:200', 'payment_method' => 'required|in:offline,cod', 'address' => 'required|array', 'address.line1' => 'required|string|max:200', 'address.city' => 'required|string|max:120', 'address.region' => 'nullable|string|max:120', 'address.postal_code' => 'required|string|max:30', 'address.country' => 'required|alpha|size:2', 'address.phone' => 'nullable|string|max:30']);
        $customer = $this->customerFor($request, $store);
        if ($customer?->store_id !== $store->id) {
            $customer = null;
        }
        abort_if($customer && $customer->status !== 'active', 403);
        if (! $customer && ! ($store->settings['guest_checkout'] ?? true)) {
            throw ValidationException::withMessages(['email' => 'Sign in to this store before checking out.']);
        }
        $tokenKey = 'order_access_'.$store->id.'_'.$data['idempotency_key'];
        $token = $request->session()->get($tokenKey, Str::random(64));
        $request->session()->put($tokenKey, $token);
        $order = app(CommerceService::class)->place($store, $this->cartFor($request, $store), $data, $customer?->id, $token);
        $request->session()->put('order_'.$order->id, $token);
        $request->session()->forget('quote_'.$store->id);

        return redirect()->route('shop.order', [$store->slug, $order->number]);
    }

    public function authorizedOrder(Request $request, Store $store, string $number): Order
    {
        $order = $store->orders()->where('number', $number)->firstOrFail();
        $customer = $this->customerFor($request, $store);
        $token = $request->session()->get('order_'.$order->id);
        $owned = $customer && $customer->store_id === $store->id && $customer->status === 'active' && $order->customer_id === $customer->id;
        abort_unless($owned || $request->session()->get('email_order_access_'.$order->id, 0) > now()->timestamp || ($token && hash_equals($order->access_token_hash, hash('sha256', $token))), 404);

        return $order;
    }

    public function emailAccess(Request $request, Store $store, string $number): RedirectResponse
    {
        $order = $store->orders()->where('number', $number)->firstOrFail();
        $request->session()->put('email_order_access_'.$order->id, now()->addHour()->timestamp);

        return redirect()->route('shop.order', [$store->slug, $order->number]);
    }

    public function order(Request $request, Store $store, string $number): Response
    {
        $order = $this->authorizedOrder($request, $store, $number);

        return Inertia::render('Storefront/Order', ['store' => $store, 'order' => $order->load(['lines', 'shipments', 'returns.lines', 'refunds', 'events'])]);
    }

    public function receipt(Request $request, Store $store, string $number): RedirectResponse
    {
        $order = $this->authorizedOrder($request, $store, $number);
        abort_unless($order->payment_method === 'offline' && $order->payment_status === 'pending' && $order->status !== 'cancelled', 403);
        $request->validate(['receipt' => 'required|file|mimes:pdf,jpg,jpeg,png|max:4096']);
        $order->payments()->firstOrFail()->update(['receipt_path' => $request->file('receipt')->store("stores/{$store->id}/receipts", 'local')]);

        return back()->with('success', 'Receipt uploaded for review. Payment remains pending until confirmed.');
    }

    public function returnOrder(Request $request, Store $store, string $number): RedirectResponse
    {
        $order = $this->authorizedOrder($request, $store, $number);
        $data = $request->validate(['reason' => 'required|string|min:5|max:2000', 'lines' => 'required|array|min:1', 'lines.*.id' => 'required|integer|distinct', 'lines.*.quantity' => 'required|integer|min:1']);
        app(CommerceService::class)->requestReturn($order, $data);

        return back()->with('success', 'Return request sent to the store.');
    }

    public function cancelOrder(Request $request, Store $store, string $number): RedirectResponse
    {
        $order = $this->authorizedOrder($request, $store, $number);
        app(CommerceService::class)->cancel($order, 'Cancelled by customer.');

        return back()->with('success', 'Order cancelled.');
    }

    public function download(Request $request, Store $store, string $number, OrderLine $line): BinaryFileResponse
    {
        $order = $this->authorizedOrder($request, $store, $number);
        abort_unless($line->order_id === $order->id && in_array($line->type, ['digital', 'downloadable'], true) && $line->digital_path && $order->payment_status === 'paid', 404);
        abort_if($order->refunds()->whereIn('status', ['requested', 'succeeded'])->exists() || $order->returns()->whereNotIn('status', ['rejected'])->exists(), 403);
        DB::transaction(function () use ($line) {
            $line = OrderLine::whereKey($line->id)->lockForUpdate()->firstOrFail();
            abort_if(($line->download_expires_at && $line->download_expires_at->isPast()) || DB::table('download_events')->where('order_line_id', $line->id)->count() >= $line->download_limit, 403, 'Download limit or expiry reached.');
            DB::table('download_events')->insert(['order_line_id' => $line->id, 'created_at' => now()]);
        });
        app(AccessService::class)->audit($store, 'digital.download', (string) $line->id);

        return response()->download(Storage::disk('local')->path($line->digital_path), $line->sku.'.'.pathinfo($line->digital_path, PATHINFO_EXTENSION), ['Cache-Control' => 'no-store']);
    }

    public function content(Request $request, Store $store): Response
    {
        $this->publicStore($store);

        return Inertia::render('Storefront/Content', ['store' => $store, 'pages' => Page::where('store_id', $store->id)->where('status', 'published')->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))->whereIn('type', ['page', 'blog'])->latest()->get(), 'faqs' => Faq::where('store_id', $store->id)->where('active', true)->orderBy('position')->get()]);
    }

    public function contact(Request $request, Store $store): RedirectResponse
    {
        $this->publicStore($store);
        ContactMessage::create($request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:200', 'subject' => 'required|string|max:200', 'body' => 'required|string|min:10|max:5000']) + ['store_id' => $store->id]);

        return back()->with('success', 'Your message has been sent.');
    }

    public function newsletter(Request $request, Store $store): RedirectResponse
    {
        $this->publicStore($store);
        $data = $request->validate(['email' => 'required|email|max:200', 'consent' => 'accepted']);
        NewsletterSubscriber::firstOrCreate(['store_id' => $store->id, 'email' => strtolower($data['email'])], ['status' => 'subscribed', 'consent_version' => 'newsletter-v1', 'consented_at' => now(), 'unsubscribe_hash' => hash('sha256', Str::random(64))]);

        return back()->with('success', 'Your subscription preference has been saved.');
    }
}
