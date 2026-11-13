<?php

namespace App\Http\Middleware;

use App\Services\DisplayPreferences;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetDisplayPreferences
{
    public function handle(Request $request, Closure $next): Response
    {
        $preferences = app(DisplayPreferences::class)->resolve($request);
        app()->setLocale($preferences['language']);
        $request->attributes->set('display_preferences', $preferences);

        return $next($request);
    }
}
