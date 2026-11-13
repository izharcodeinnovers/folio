<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSaasHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $central = strtolower(config('tenancy.central_domain'));
        $slug = str_ends_with($host, '.'.$central) ? substr($host, 0, -strlen('.'.$central)) : null;
        abort_unless($host === $central || ($slug && preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $slug) && ! in_array($slug, config('tenancy.reserved_slugs'), true)), 404);
        $request->attributes->set('store_subdomain', $slug);

        return $next($request);
    }
}
