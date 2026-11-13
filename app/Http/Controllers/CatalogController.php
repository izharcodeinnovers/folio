<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Services\AccessService;
use App\Services\CommerceService;
use App\Services\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(Request $request, Store $store, AccessService $access): Response
    {
        $access->store($request->user(), $store, 'catalog', false);

        return Inertia::render('Vendor/Products', ['store' => $store, 'filters' => $request->only('search', 'status'), 'products' => $store->products()->with(['category:id,name', 'variants'])->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search')->substr(0, 120).'%'))->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest()->paginate(12)->withQueryString()]);
    }

    public function edit(Request $request, Store $store, ?Product $product = null): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'catalog');
        abort_if($product && $product->store_id !== $store->id, 404);

        return Inertia::render('Vendor/ProductEdit', ['store' => $store, 'product' => $product?->load('variants'), 'categories' => Category::where('store_id', $store->id)->orderBy('name')->get(['id', 'name'])]);
    }

    public function save(SaveProductRequest $request, Store $store, ?Product $product = null): RedirectResponse
    {
        abort_if($product && $product->store_id !== $store->id, 404);
        $data = $request->validated();
        DB::transaction(function () use ($request, $store, &$product, $data) {
            Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            if (! $product) {
                app(EntitlementService::class)->check($store, 'products', $store->products()->count());
            }
            $attributes = collect($data)->except(['variants', 'image', 'digital_file'])->all();
            if ($request->hasFile('image')) {
                $attributes['image_path'] = $request->file('image')->store("stores/{$store->id}/images", 'public');
            }
            if ($request->hasFile('digital_file')) {
                $attributes['digital_path'] = $request->file('digital_file')->store("stores/{$store->id}/digital", 'local');
            }
            if ($data['type'] === 'digital' && $data['status'] === 'published' && empty($attributes['digital_path']) && ! $product?->digital_path) {
                throw ValidationException::withMessages(['digital_file' => 'Upload a private file before publishing a digital product.']);
            }
            if ($product) {
                $product->update($attributes);
            } else {
                $product = $store->products()->create($attributes);
            }
            $kept = [];
            foreach ($data['variants'] as $line) {
                $variant = ! empty($line['id']) ? $product->variants()->lockForUpdate()->findOrFail($line['id']) : null;
                if (ProductVariant::where('store_id', $store->id)->where('sku', $line['sku'])->when($variant, fn ($q) => $q->whereKeyNot($variant->id))->exists()) {
                    throw ValidationException::withMessages(['variants' => 'This SKU already exists in the store: '.$line['sku']]);
                }
                $values = collect($line)->except(['id', 'initial_stock'])->all();
                $values['active'] = true;
                if ($variant) {
                    $variant->update($values);
                } else {
                    $variant = $product->variants()->create($values + ['store_id' => $store->id]);
                    if (! empty($line['initial_stock'])) {
                        app(CommerceService::class)->adjust($variant, $line['initial_stock'], 'Opening stock', $request->user()->id);
                    }
                }
                $kept[] = $variant->id;
            }
            $product->variants()->whereNotIn('id', $kept)->update(['active' => false]);
            app(AccessService::class)->audit($store, 'product.saved', "product:{$product->id}");
        }, 3);

        return redirect()->route('vendor.products.index', $store)->with('success', 'Product saved.');
    }

    public function destroy(Request $request, Store $store, Product $product): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'catalog');
        abort_unless($product->store_id === $store->id, 404);
        $product->update(['status' => 'archived']);
        $product->delete();
        app(AccessService::class)->audit($store, 'product.archived', "product:{$product->id}");

        return back()->with('success', 'Product archived. Existing orders are preserved.');
    }
}
