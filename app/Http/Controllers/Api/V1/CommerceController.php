<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Models\Store;
use App\Services\AccessService;
use App\Services\StoreFeatures;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommerceController extends Controller
{
    private function authorizeStore(Request $request, Store $store, string $ability): void
    {
        abort_unless(app(StoreFeatures::class)->enabled($store, 'api'), 403, 'API access is unavailable for this subscription or store type.');
        app(AccessService::class)->store($request->user(), $store, $ability === 'products.read' ? 'catalog' : 'orders');
        abort_unless($request->user()->currentAccessToken() && $request->user()->tokenCan('store:'.$store->id.':'.$ability), 403);
    }

    public function products(Request $request, Store $store): AnonymousResourceCollection
    {
        $this->authorizeStore($request, $store, 'products.read');

        return ProductResource::collection($store->products()->with('variants')->latest()->paginate(50));
    }

    public function orders(Request $request, Store $store): AnonymousResourceCollection
    {
        $this->authorizeStore($request, $store, 'orders.read');

        return OrderResource::collection($store->orders()->with('lines')->latest()->paginate(50));
    }
}
