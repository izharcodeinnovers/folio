<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\Store;
use App\Models\User;
use App\Services\AccessService;
use App\Services\StoreUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class VendorSessionController extends Controller
{
    public function create(Store $store): Response
    {
        return Inertia::render('Auth/Login', ['canResetPassword' => true, 'postUrl' => route('vendor.login.store', $store), 'storeName' => $store->name]);
    }

    public function store(LoginRequest $request, Store $store): RedirectResponse
    {
        $request->authenticate();
        if (! app(AccessService::class)->membership($request->user('web'), $store)) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages(['email' => 'These credentials do not have access to this store.']);
        }
        if ($request->user('web')->requiresEmailVerification()) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages(['email' => 'Verify your email through the central vendor sign-in page before opening this store.']);
        }
        $request->session()->regenerate();

        return redirect()->route('vendor.dashboard', $store);
    }

    public function handoff(Request $request, Store $store): \Symfony\Component\HttpFoundation\Response
    {
        app(AccessService::class)->store($request->user('web'), $store);
        $token = Str::random(64);
        DB::table('vendor_login_tokens')->where('expires_at', '<', now())->delete();
        DB::table('vendor_login_tokens')->insert(['user_id' => $request->user('web')->id, 'store_id' => $store->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinute()]);

        return Inertia::location(app(StoreUrl::class)->for($store, 'vendor/session/'.$token));
    }

    public function consume(Request $request, Store $store, string $token): RedirectResponse
    {
        $user = DB::transaction(function () use ($token, $store) {
            $handoff = DB::table('vendor_login_tokens')->where('token_hash', hash('sha256', $token))->where('store_id', $store->id)->where('expires_at', '>', now())->lockForUpdate()->first();
            abort_unless($handoff, 403, 'This sign-in link expired. Sign in again.');
            $user = User::findOrFail($handoff->user_id);
            app(AccessService::class)->store($user, $store);
            DB::table('vendor_login_tokens')->where('id', $handoff->id)->delete();

            return $user;
        });
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('vendor.dashboard', $store)->withHeaders(['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']);
    }

    public function destroy(Request $request, Store $store): \Symfony\Component\HttpFoundation\Response
    {
        $userId = $request->user('web')->id;
        $token = Str::random(64);
        $expiresAt = now()->addMinutes(5);
        Cache::put('vendor-logout:'.hash('sha256', $token), $userId, $expiresAt);
        DB::table('vendor_login_tokens')->where('user_id', $userId)->where('store_id', $store->id)->delete();

        Auth::guard('web')->logout();
        $request->session()->forget('url.intended');
        $request->session()->regenerate(true);

        $response = Inertia::location(URL::temporarySignedRoute('vendor.logout.complete', $expiresAt, ['token' => $token]));
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    public function completeLogout(Request $request, string $token): RedirectResponse
    {
        $key = 'vendor-logout:'.hash('sha256', $token);
        $completed = Cache::lock($key.':lock', 10)->get(function () use ($request, $key): bool {
            $userId = Cache::get($key);
            abort_unless($userId && (! $request->user('web') || $request->user('web')->id === $userId), 403);
            Cache::forget($key);

            Auth::guard('web')->logout();
            $request->session()->forget('url.intended');
            $request->session()->regenerate(true);

            return true;
        });
        abort_unless($completed, 403);

        return redirect()->route('login')->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }
}
