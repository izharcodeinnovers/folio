<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\StoreUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

class LegacyStorefrontRedirectController extends Controller
{
    public function __invoke(Request $request, Store $store, ?string $path = null): RedirectResponse
    {
        if ($request->has('signature')) {
            abort_unless($request->hasValidSignature(), 403);
            $parameters = ['store' => $store->slug];
            $route = null;
            if (preg_match('#^order-access/([^/]+)$#D', $path ?? '', $matches)) {
                $route = 'shop.order.access';
                $parameters['number'] = $matches[1];
            } elseif (preg_match('#^account/verify/(\d+)/([^/]+)$#D', $path ?? '', $matches)) {
                $route = 'customer.verify';
                $parameters += ['customer' => $matches[1], 'hash' => $matches[2]];
            } elseif (preg_match('#^unsubscribe/(\d+)$#D', $path ?? '', $matches)) {
                $route = 'shop.unsubscribe';
                $parameters['subscriber'] = $matches[1];
            }
            abort_unless($route, 403);
            $expiration = $request->filled('expires') ? Carbon::createFromTimestamp($request->integer('expires')) : now()->addMinutes(15);

            return redirect(URL::temporarySignedRoute($route, $expiration, $parameters))->withHeaders(['Referrer-Policy' => 'no-referrer']);
        }
        $path = $path === 'account/login' ? 'login' : $path;
        $url = app(StoreUrl::class)->for($store, $path ?? '');
        $query = $request->query();

        return redirect($url.($query ? '?'.http_build_query($query) : ''), 301);
    }
}
