<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ApiTokenController extends Controller
{
    public function index(Request $request, Store $store): Response
    {
        Gate::authorize('update', $store);

        return Inertia::render('Vendor/ApiTokens', ['store' => $store, 'tokens' => $request->user()->tokens()->where('name', 'like', 'store:'.$store->id.':%')->get(['id', 'name', 'abilities', 'last_used_at', 'expires_at']), 'newToken' => session('newToken')]);
    }

    public function store(Request $request, Store $store): RedirectResponse
    {
        Gate::authorize('update', $store);
        app(AccessService::class)->store($request->user(), $store, 'settings');
        $data = $request->validate(['name' => 'required|alpha_dash|max:80', 'abilities' => 'required|array|min:1|max:2', 'abilities.*' => 'required|distinct|in:products.read,orders.read']);
        $token = $request->user()->createToken('store:'.$store->id.':'.$data['name'], array_map(fn ($ability) => 'store:'.$store->id.':'.$ability, $data['abilities']), now()->addDays(90));
        app(AccessService::class)->audit($store, 'api.token_created', $data['name']);

        return back()->with('success', 'Token created. Copy it now; it is shown once.')->with('newToken', $token->plainTextToken);
    }

    public function destroy(Request $request, Store $store, int $token): RedirectResponse
    {
        Gate::authorize('update', $store);
        $request->user()->tokens()->where('name', 'like', 'store:'.$store->id.':%')->findOrFail($token)->delete();
        app(AccessService::class)->audit($store, 'api.token_revoked', (string) $token);

        return back()->with('success', 'Token revoked.');
    }
}
