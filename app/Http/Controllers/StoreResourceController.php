<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PageRevision;
use App\Models\Store;
use App\Services\AccessService;
use App\Services\ResourceRegistry;
use App\Services\StoreFeatures;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StoreResourceController extends Controller
{
    public function index(Request $request, Store $store, string $resource): Response
    {
        abort_if($resource === 'pages' && $store->storefrontState, 410, 'Storefront pages are managed in Themes.');
        $definition = ResourceRegistry::get($resource);
        abort_unless(app(StoreFeatures::class)->enabled($store, $resource), 403, 'This module is unavailable for your subscription or store type.');
        app(AccessService::class)->store($request->user(), $store, $definition['permission'], false);

        return Inertia::render('Shared/Resources', ['store' => $store, 'title' => $definition['title'], 'resource' => $resource, 'fields' => ResourceRegistry::fields($definition), 'readonly' => $definition['readonly'] ?? false, 'baseUrl' => route('vendor.resources.index', [$store, $resource]), 'filters' => $request->only('search'), 'records' => $definition['model']::where('store_id', $store->id)->when($request->filled('search'), fn ($q) => $q->where($definition['search'], 'like', '%'.$request->string('search')->substr(0, 120).'%'))->latest()->paginate(15)->withQueryString()]);
    }

    public function save(Request $request, Store $store, string $resource, ?int $record = null): RedirectResponse
    {
        abort_if($resource === 'pages' && $store->storefrontState, 410, 'Storefront pages are managed in Themes.');
        $definition = ResourceRegistry::get($resource);
        abort_unless(app(StoreFeatures::class)->enabled($store, $resource), 403, 'This module is unavailable for your subscription or store type.');
        app(AccessService::class)->store($request->user(), $store, $definition['permission']);
        $model = $record ? $definition['model']::where('store_id', $store->id)->findOrFail($record) : new $definition['model'];
        abort_if(($definition['readonly'] ?? false) && ! $record, 403);
        $rules = $definition['fields'];
        if (in_array($resource, ['categories', 'pages', 'coupons'], true)) {
            $key = $resource === 'coupons' ? 'code' : 'slug';
            $rules[$key] = [...explode('|', $rules[$key]), Rule::unique($model->getTable(), $key)->where('store_id', $store->id)->ignore($model->id)];
        }
        $data = $request->validate($rules);
        if ($resource === 'coupons') {
            $data['code'] = strtoupper($data['code']);
            if ($data['type'] === 'percent' && $data['value'] > 10000) {
                throw ValidationException::withMessages(['value' => 'Percentage must be at most 10000 basis points (100%).']);
            }
        }
        if ($resource === 'categories' && ! empty($data['parent_id'])) {
            $ancestor = Category::where('store_id', $store->id)->findOrFail($data['parent_id']);
            $visited = [];
            while ($ancestor) {
                if ($ancestor->id === $model->id || in_array($ancestor->id, $visited, true)) {
                    throw ValidationException::withMessages(['parent_id' => 'Category hierarchies cannot contain cycles.']);
                }
                $visited[] = $ancestor->id;
                $ancestor = $ancestor->parent;
            }
        }
        DB::transaction(function () use ($model, $data, $resource, $store, $request, $record) {
            if ($resource === 'pages' && $record) {
                PageRevision::create(['page_id' => $model->id, 'snapshot' => $model->toArray(), 'user_id' => $request->user()->id]);
            }
            $model->fill($data);
            $model->store_id = $store->id;
            if ($resource === 'support' && ! $record) {
                $model->tenant_id = $store->tenant_id;
                $model->user_id = $request->user()->id;
            }
            $model->save();
            app(AccessService::class)->audit($store, $resource.'.saved', (string) $model->id);
        });

        return back()->with('success', 'Changes saved.');
    }

    public function destroy(Request $request, Store $store, string $resource, int $record): RedirectResponse
    {
        abort_if($resource === 'pages' && $store->storefrontState, 410, 'Storefront pages are managed in Themes.');
        $definition = ResourceRegistry::get($resource);
        abort_unless(app(StoreFeatures::class)->enabled($store, $resource), 403, 'This module is unavailable for your subscription or store type.');
        app(AccessService::class)->store($request->user(), $store, $definition['permission']);
        abort_if(in_array($resource, ['support', 'contacts'], true), 403, 'Close historical cases instead.');
        $model = $definition['model']::where('store_id', $store->id)->findOrFail($record);
        if ($resource === 'categories' && $model->children()->exists()) {
            throw ValidationException::withMessages(['delete' => 'Move child categories before deleting this category.']);
        }
        if ($resource === 'coupons' && $model->used > 0) {
            throw ValidationException::withMessages(['delete' => 'Deactivate redeemed coupons to preserve order history.']);
        }
        $model->delete();
        app(AccessService::class)->audit($store, $resource.'.deleted', (string) $record);

        return back()->with('success', 'Record deleted.');
    }
}
