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
        $status = in_array($request->query('status'), ['draft', 'published'], true) ? $request->query('status') : null;

        return Inertia::render('Vendor/Products', ['store' => $store, 'filters' => ['search' => $request->query('search', ''), 'status' => $status], 'products' => $store->products()->whereIn('status', ['draft', 'published'])->with(['categories:id,name', 'variants'])->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search')->substr(0, 120).'%'))->when($status, fn ($q) => $q->where('status', $status))->latest()->paginate(12)->withQueryString()]);
    }

    public function edit(Request $request, Store $store, ?Product $product = null): Response
    {
        app(AccessService::class)->store($request->user(), $store, 'catalog');
        abort_if($product && $product->store_id !== $store->id, 404);

        return Inertia::render('Vendor/ProductEdit', ['store' => $store, 'product' => $product?->load(['variants', 'categories:id,name']), 'categories' => Category::where('store_id', $store->id)->orderBy('name')->get(['id', 'name', 'parent_id'])]);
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
            $previousType = $product?->type;
            $previousHasVariants = in_array($previousType, ['configurable', 'physical', 'digital'], true);
            $hasVariants = in_array($data['type'], ['configurable', 'physical', 'digital'], true);
            $variantsToTransfer = collect();
            if ($product && $previousType !== $data['type']) {
                if ($previousType === 'simple' && $product->reserved > 0) {
                    throw ValidationException::withMessages(['type' => 'Fulfill or cancel reserved simple-product orders before changing its type.']);
                }
                if ($previousType === 'simple' && $hasVariants && $product->on_hand > 0) {
                    $allocated = collect($data['variants'] ?? [])->sum(fn (array $variant): int => (int) ($variant['initial_stock'] ?? 0));
                    if ($allocated !== $product->on_hand) {
                        throw ValidationException::withMessages(['variants' => 'Allocate all existing simple-product stock across the new variants.']);
                    }
                    app(CommerceService::class)->adjustProduct($product, -$product->on_hand, 'Moved to product variants', $request->user()->id);
                } elseif ($previousType === 'simple' && $product->on_hand > 0) {
                    throw ValidationException::withMessages(['type' => 'Remove simple-product stock before changing to a non-stocked type.']);
                }
                if ($previousHasVariants && ! $hasVariants) {
                    $variantsToTransfer = $product->variants()->where('active', true)->lockForUpdate()->get();
                    if ($product->variants()->where('reserved', '>', 0)->exists()) {
                        throw ValidationException::withMessages(['type' => 'Fulfill or cancel reserved variant orders before changing the product type.']);
                    }
                    if ($data['type'] !== 'simple' && $variantsToTransfer->sum('on_hand') > 0) {
                        throw ValidationException::withMessages(['type' => 'Remove active variant stock before changing to a non-stocked type.']);
                    }
                }
            }
            $attributes = collect($data)->except(['variants', 'category_ids', 'image', 'digital_file', 'initial_stock'])->all();
            $attributes['category_id'] = $data['category_ids'][0] ?? null;
            if ($hasVariants) {
                $attributes['sku'] = null;
                $attributes['price_minor'] = null;
                $attributes['weight_grams'] = null;
            }
            if (! in_array($data['type'], ['digital', 'downloadable'], true)) {
                $attributes['digital_path'] = null;
            }
            if ($request->hasFile('image')) {
                $attributes['image_path'] = $request->file('image')->store("stores/{$store->id}/images", 'public');
            }
            if ($request->hasFile('digital_file')) {
                $attributes['digital_path'] = $request->file('digital_file')->store("stores/{$store->id}/digital", 'local');
            }
            if (in_array($data['type'], ['digital', 'downloadable'], true) && $data['status'] === 'published' && empty($attributes['digital_path']) && ! $product?->digital_path) {
                throw ValidationException::withMessages(['digital_file' => 'Upload a private file before publishing a digital product.']);
            }
            if (in_array($data['type'], ['simple', 'downloadable', 'virtual'], true) && ProductVariant::where('store_id', $store->id)->where('sku', $data['sku'])->when($product, fn ($query) => $query->where('product_id', '!=', $product->id))->exists()) {
                throw ValidationException::withMessages(['sku' => 'This SKU already exists in the store: '.$data['sku']]);
            }
            if ($product) {
                $product->update($attributes);
            } else {
                $product = $store->products()->create($attributes);
            }
            $product->categories()->sync($data['category_ids'] ?? []);
            if ($data['type'] === 'simple' && $previousType !== 'simple') {
                foreach ($variantsToTransfer as $variant) {
                    if ($variant->on_hand > 0) {
                        app(CommerceService::class)->adjust($variant, -$variant->on_hand, 'Moved to simple product', $request->user()->id);
                    }
                }
                $openingStock = $variantsToTransfer->sum('on_hand') ?: (int) ($data['initial_stock'] ?? 0);
                if ($openingStock > 0) {
                    app(CommerceService::class)->adjustProduct($product, $openingStock, $variantsToTransfer->isNotEmpty() ? 'Moved from product variants' : 'Opening stock', $request->user()->id);
                }
            }
            $kept = [];
            foreach ($data['variants'] ?? [] as $line) {
                $variant = ! empty($line['id']) ? $product->variants()->lockForUpdate()->findOrFail($line['id']) : null;
                if (ProductVariant::where('store_id', $store->id)->where('sku', $line['sku'])->when($variant, fn ($q) => $q->whereKeyNot($variant->id))->exists() || Product::withTrashed()->where('store_id', $store->id)->where('sku', $line['sku'])->exists()) {
                    throw ValidationException::withMessages(['variants' => 'This SKU already exists in the store: '.$line['sku']]);
                }
                $values = collect($line)->except(['id', 'initial_stock'])->all();
                $values['active'] = $line['active'] ?? true;
                if ($variant) {
                    $variant->update($values);
                    if ($previousType === 'simple' && $hasVariants && ! empty($line['initial_stock'])) {
                        app(CommerceService::class)->adjust($variant, $line['initial_stock'], 'Moved from simple product', $request->user()->id);
                    }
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
        $product->delete();
        app(AccessService::class)->audit($store, 'product.deleted', "product:{$product->id}");

        return redirect()->route('vendor.products.index', $store)->with('success', 'Product deleted. Existing orders remain available.');
    }
}
