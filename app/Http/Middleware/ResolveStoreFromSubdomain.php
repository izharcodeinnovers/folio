<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Services\StoreFeatures;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveStoreFromSubdomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->route('store');
        if (is_string($store)) {
            $store = Store::where('slug', $store)->first();
            if ($store) {
                $request->route()->setParameter('store', $store);
            }
        }
        abort_unless($store instanceof Store && $store->slug === $request->attributes->get('store_subdomain'), 404);
        $request->attributes->set('current_store', $store);
        $prelaunch = $store->hasPrelaunchPage() && $request->routeIs('shop.home') && $request->isMethodSafe();
        try {
            if (! $request->is('vendor*')) {
                abort_unless($store->hasPublicStorefront() || $prelaunch, 404, 'This store is unavailable.');
            }

            $module = match (true) {
                $request->routeIs('shop.home', 'shop.products', 'shop.product', 'customer.wishlist') => 'catalog',
                $request->routeIs('shop.cart*', 'shop.checkout', 'shop.quotes', 'shop.place') => 'orders',
                $request->routeIs('shop.content') => 'content',
                $request->routeIs('customer.reviews') => 'marketing',
                default => null,
            };
            if ($module && ! $prelaunch) {
                abort_unless(app(StoreFeatures::class)->enabled($store, $module), 403, 'This module is unavailable for this store.');
            }

            return $next($request);
        } finally {
            $request->attributes->remove('current_store');
        }
    }
}
