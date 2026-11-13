<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Services\AccessService;
use App\Services\StoreFeatures;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStoreOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->route('store');
        if (is_string($store)) {
            $store = Store::where('slug', $store)->firstOrFail();
            $request->route()->setParameter('store', $store);
        }
        app(AccessService::class)->store($request->user('web'), $store);
        $module = match (true) {
            $request->routeIs('vendor.api-tokens*') => 'api',
            $request->routeIs('vendor.team*') => 'team',
            default => null,
        };
        if ($module) {
            abort_unless(app(StoreFeatures::class)->enabled($store, $module), 403, 'This module is unavailable for your subscription or store type.');
        }

        return $next($request);
    }
}
