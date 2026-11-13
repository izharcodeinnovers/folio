<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\NotificationDelivery;
use App\Models\PlatformSetting;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CustomerRecoveryController extends Controller
{
    public function create(Store $store, ?string $token = null): Response
    {
        return Inertia::render('Customer/Recovery', ['store' => $store, 'token' => $token]);
    }

    public function send(Request $request, Store $store): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:200']);
        $customer = Customer::where('store_id', $store->id)->where('email', strtolower($data['email']))->where('status', 'active')->first();
        if ($customer) {
            DB::transaction(function () use ($customer, $store) {
                $token = Str::random(64);
                DB::table('customer_recovery_tokens')->where('customer_id', $customer->id)->where('purpose', 'reset')->delete();
                DB::table('customer_recovery_tokens')->insert(['customer_id' => $customer->id, 'purpose' => 'reset', 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHour(), 'created_at' => now(), 'updated_at' => now()]);
                NotificationDelivery::create(['store_id' => $store->id, 'event_key' => 'customer.reset:'.Str::uuid(), 'recipient' => $customer->email, 'subject' => 'Reset your '.$store->name.' password', 'body' => 'Reset your store password using this one-time link, valid for one hour: '.route('customer.reset', [$store->slug, $token])]);
            });
        }

        return back()->with('success', 'If an active account exists, a recovery email has been queued.');
    }

    public function reset(Request $request, Store $store, string $token): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()]]);
        DB::transaction(function () use ($store, $token, $data) {
            $record = DB::table('customer_recovery_tokens')->where('token_hash', hash('sha256', $token))->where('purpose', 'reset')->lockForUpdate()->first();
            if (! $record || $record->used_at || now()->gte($record->expires_at)) {
                throw ValidationException::withMessages(['password' => 'This recovery link is invalid or expired.']);
            }
            $customer = Customer::where('store_id', $store->id)->where('status', 'active')->lockForUpdate()->findOrFail($record->customer_id);
            $customer->update(['password' => $data['password'], 'remember_token' => Str::random(60)]);
            DB::table('customer_recovery_tokens')->where('id', $record->id)->update(['used_at' => now()]);
        });

        return redirect()->route('customer.login', $store->slug)->with('success', 'Your password has been reset.');
    }

    public function sendVerification(Request $request, Store $store): RedirectResponse
    {
        $customer = app(CustomerAccountController::class)->customer($store);
        if (! PlatformSetting::current()->email_verification_enabled || $customer->hasVerifiedEmail()) {
            return back();
        }
        $customer->sendEmailVerificationNotification();

        return back()->with('success', 'Verification email queued.');
    }

    public function verify(Request $request, Store $store, Customer $customer, string $hash): RedirectResponse
    {
        abort_unless($customer->store_id === $store->id && hash_equals(sha1($customer->email), $hash), 404);
        $customer->update(['email_verified_at' => now()]);

        return redirect()->route('customer.account', $store->slug)->with('success', 'Email address verified.');
    }
}
