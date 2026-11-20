<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Store;
use App\Models\SupportTicket;
use App\Models\Wishlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CustomerAccountController extends Controller
{
    public function login(Store $store): Response
    {

        return Inertia::render('Auth/PanelLogin', ['store' => $store, 'panel' => 'customer', 'title' => 'Welcome to '.$store->name, 'postUrl' => route('customer.login.store', $store->slug)]);
    }

    public function authenticate(Request $request, Store $store): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:200', 'password' => 'required|string|max:200', 'name' => 'nullable|string|max:200', 'register' => 'required|boolean']);
        $data['email'] = strtolower($data['email']);
        if ($data['register']) {
            $request->validate(['name' => 'required|string|max:200', 'password' => ['required', Password::min(10)->letters()->numbers()], 'email' => [Rule::unique('customers')->where('store_id', $store->id)]]);
            Customer::create(['store_id' => $store->id, 'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']])->sendEmailVerificationNotification();
        }
        if (! Auth::guard('customer')->attempt(['store_id' => $store->id, 'email' => $data['email'], 'password' => $data['password'], 'status' => 'active'])) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match an active account at this store.']);
        }
        $request->session()->regenerate();
        $request->session()->put('password_hash_customer', Auth::guard('customer')->user()->getAuthPassword());

        return redirect()->route('customer.account', $store->slug);
    }

    public function customer(Store $store): Customer
    {
        $customer = Auth::guard('customer')->user();
        abort_unless($customer && $customer->store_id === $store->id && $customer->status === 'active', 403);

        return $customer;
    }

    public function account(Store $store): Response
    {
        $customer = $this->customer($store);

        return Inertia::render('Customer/Account', ['store' => $store, 'customer' => $customer, 'orders' => $store->orders()->where('customer_id', $customer->id)->latest()->paginate(10), 'addresses' => CustomerAddress::where('customer_id', $customer->id)->get(), 'wishlist' => Wishlist::where('customer_id', $customer->id)->with(['product.variants' => fn ($q) => $q->where('active', true)])->get(), 'tickets' => SupportTicket::where('customer_id', $customer->id)->with(['messages' => fn ($q) => $q->where('internal', false)])->latest()->get()]);
    }

    public function wishlistIndex(Store $store): Response
    {
        $customer = $this->customer($store);
        $items = Wishlist::where('customer_id', $customer->id)
            ->whereHas('product', fn ($query) => $query->where('store_id', $store->id))
            ->with(['product' => fn ($query) => $query
                ->where('store_id', $store->id)
                ->with([
                    'variants' => fn ($variants) => $variants->where('active', true),
                    'category:id,name',
                ])])
            ->latest()
            ->get();

        return Inertia::render('Storefront/Wishlist', ['store' => $store, 'items' => $items]);
    }

    public function profile(Request $request, Store $store): RedirectResponse
    {
        $customer = $this->customer($store);
        $data = $request->validate(['name' => 'required|string|max:200', 'current_password' => 'nullable|string', 'password' => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()]]);
        if (! empty($data['password'])) {
            if (! Hash::check($data['current_password'] ?? '', $customer->password)) {
                throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
            }
            $customer->password = $data['password'];
        }
        $customer->name = $data['name'];
        $customer->save();

        return back()->with('success', 'Account updated.');
    }

    public function address(Request $request, Store $store, ?CustomerAddress $address = null): RedirectResponse
    {
        $customer = $this->customer($store);
        if ($address) {
            abort_unless($address->customer_id === $customer->id && $address->store_id === $store->id, 404);
        }
        $data = $request->validate(['name' => 'required|string|max:120', 'line1' => 'required|string|max:200', 'line2' => 'nullable|string|max:200', 'city' => 'required|string|max:120', 'region' => 'nullable|string|max:120', 'postal_code' => 'required|string|max:30', 'country' => 'required|alpha|size:2', 'phone' => 'nullable|string|max:30']);
        $address ??= new CustomerAddress(['customer_id' => $customer->id, 'store_id' => $store->id]);
        $address->fill($data)->save();

        return back()->with('success', 'Address saved.');
    }

    public function removeAddress(Request $request, Store $store, CustomerAddress $address): RedirectResponse
    {
        $customer = $this->customer($store);
        abort_unless($address->customer_id === $customer->id && $address->store_id === $store->id, 404);
        $address->delete();

        return back()->with('success', 'Address removed.');
    }

    public function wishlist(Request $request, Store $store, Product $product): RedirectResponse
    {
        $customer = $this->customer($store);
        abort_unless($product->store_id === $store->id && $product->status === 'published', 404);
        $entry = Wishlist::where('customer_id', $customer->id)->where('product_id', $product->id)->first();
        if ($entry) {
            $entry->delete();
        } else {
            Wishlist::create(['customer_id' => $customer->id, 'product_id' => $product->id]);
        }

        return back()->with('success', $entry ? 'Removed from wishlist.' : 'Saved to wishlist.');
    }

    public function review(Request $request, Store $store, Product $product): RedirectResponse
    {
        $customer = $this->customer($store);
        abort_unless($product->store_id === $store->id, 404);
        $purchased = $store->orders()->where('customer_id', $customer->id)->where('payment_status', 'paid')->whereHas('lines', fn ($q) => $q->where('product_id', $product->id)->orWhereIn('product_variant_id', $product->variants()->select('id')))->exists();
        abort_unless($purchased, 403, 'Reviews require a verified purchase.');
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'body' => 'required|string|min:5|max:3000']);
        ProductReview::updateOrCreate(['store_id' => $store->id, 'customer_id' => $customer->id, 'product_id' => $product->id], $data + ['status' => 'pending']);

        return back()->with('success', 'Your review was submitted for moderation.');
    }

    public function ticket(Request $request, Store $store): RedirectResponse
    {
        $customer = $this->customer($store);
        SupportTicket::create($request->validate(['subject' => 'required|string|max:200', 'body' => 'required|string|min:10|max:10000']) + ['store_id' => $store->id, 'tenant_id' => $store->tenant_id, 'customer_id' => $customer->id]);

        return back()->with('success', 'Support request created.');
    }

    public function logout(Request $request, Store $store): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('shop.home', $store->slug);
    }
}
