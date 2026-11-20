<?php

return [
    'central_domain' => parse_url(env('APP_URL', 'http://localhost'), PHP_URL_HOST) ?: 'localhost',
    'scheme' => parse_url(env('APP_URL', 'http://localhost'), PHP_URL_SCHEME) ?: 'http',
    'port' => parse_url(env('APP_URL', 'http://localhost'), PHP_URL_PORT),
    'reserved_slugs' => ['www', 'admin', 'api', 'mail', 'app', 'support', 'static', 'cdn', 'assets', 'vendor', 'account', 'status'],
];
