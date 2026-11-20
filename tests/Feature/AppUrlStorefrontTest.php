<?php

use App\Models\Store;
use App\Services\StoreUrl;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

it('serves the configured app host and store subdomains despite legacy overrides', function (string $appUrl, string $centralUrl, string $storeUrl) {
    $this->withoutVite();
    $environment = Env::getRepository();
    $values = ['APP_URL' => $appUrl, 'SAAS_CENTRAL_DOMAIN' => 'obsolete.test', 'SAAS_SCHEME' => 'ftp', 'SAAS_PORT' => '9999'];
    $original = [];

    try {
        foreach ($values as $key => $value) {
            $original[$key] = $environment->get($key);
            $environment->set($key, $value);
        }

        config(['app.url' => $appUrl, 'tenancy' => require config_path('tenancy.php')]);
        Route::setRoutes(new RouteCollection);
        Route::middleware('web')->group(base_path('routes/web.php'));
        Route::getRoutes()->refreshNameLookups();
        app('url')->setRoutes(Route::getRoutes());

        $store = Store::factory()->create(['slug' => 'sample-store']);

        expect(app(StoreUrl::class)->central())->toBe($centralUrl);
        expect($store->storefront_url)->toBe($storeUrl);
        $this->get($centralUrl)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Home'));
        $this->get($storeUrl)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Storefront/ComingSoon')->where('store.slug', 'sample-store'));
        $this->get(str_replace('sample-store.', 'unknown-store.', $storeUrl))->assertNotFound();
        $this->get('http://unrelated.test/')->assertNotFound();
    } finally {
        foreach ($original as $key => $value) {
            if ($value === null) {
                $environment->clear($key);
            } else {
                $environment->set($key, $value);
            }
        }
    }
})->with([
    ['http://localhost:8000', 'http://localhost:8000/', 'http://sample-store.localhost:8000'],
    ['http://name.test', 'http://name.test/', 'http://sample-store.name.test'],
    ['https://custom.example/', 'https://custom.example/', 'https://sample-store.custom.example'],
]);
