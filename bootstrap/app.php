<?php

use App\Http\Middleware\EnsureCentralDomain;
use App\Http\Middleware\EnsureEmailVerificationConfigured;
use App\Http\Middleware\EnsureSaasHost;
use App\Http\Middleware\EnsureStoreOwner;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveStoreFromSubdomain;
use App\Http\Middleware\SetDisplayPreferences;
use App\Models\Store;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

$application = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(EnsureSaasHost::class);
        $middleware->alias([
            'central' => EnsureCentralDomain::class,
            'verified' => EnsureEmailVerificationConfigured::class,
            'store.host' => ResolveStoreFromSubdomain::class,
            'store.owner' => EnsureStoreOwner::class,
        ]);
        $middleware->web(append: [
            SetDisplayPreferences::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->routeIs('invitations.accept', 'invitations.store')) {
                return route('invitations.join', $request->route('token'));
            }
            if ($request->is('admin/*')) {
                return route('admin.login');
            }
            $store = $request->route('store');
            if ($store && $request->attributes->get('store_subdomain')) {
                return route($request->is('vendor*') ? 'vendor.login' : 'customer.login', $store instanceof Store ? $store->slug : $store);
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['api_key', 'webhook_secret']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

$application->useLangPath(resource_path('lang'));

return $application;
