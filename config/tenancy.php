<?php

return [
    'central_domain' => env('SAAS_CENTRAL_DOMAIN', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST) ?: 'localhost'),
    'scheme' => env('SAAS_SCHEME', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_SCHEME) ?: 'http'),
    'port' => env('SAAS_PORT', parse_url(env('APP_URL', 'http://localhost'), PHP_URL_PORT)),
    'reserved_slugs' => ['www', 'admin', 'api', 'mail', 'app', 'support', 'static', 'cdn', 'assets', 'vendor', 'account', 'status'],
];
