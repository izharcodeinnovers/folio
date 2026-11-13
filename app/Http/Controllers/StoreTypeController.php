<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTypeRequest;
use App\Models\StoreType;
use App\Services\AccessService;
use App\Services\StoreFeatures;
use App\Services\ThemeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StoreTypeController extends Controller
{
    public function index(Request $request): Response
    {
        app(AccessService::class)->platform('store-types');
        $request->validate(['search' => 'nullable|string|max:120', 'status' => 'nullable|in:active,inactive', 'sort' => 'nullable|in:name,sort_order,stores_count']);
        $types = StoreType::withCount('stores')->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))->orderBy($request->input('sort', 'sort_order'))->orderBy('id')->paginate(12)->withQueryString();

        return Inertia::render('Admin/StoreTypes', ['types' => $types, 'modules' => StoreFeatures::MODULES, 'filters' => $request->only('search', 'status', 'sort')]);
    }

    public function show(StoreType $storeType): Response
    {
        app(AccessService::class)->platform('store-types');

        return Inertia::render('Admin/StoreTypeDetail', ['type' => $storeType->loadCount('stores'), 'stores' => $storeType->stores()->with('owner:id,name,email')->latest()->paginate(15)]);
    }

    public function store(StoreTypeRequest $request): RedirectResponse
    {
        $type = StoreType::create($request->validated());
        app(ThemeRegistry::class)->seedDefaults();
        app(AccessService::class)->audit(null, 'store_type.created', (string) $type->id);

        return back()->with('success', 'Store type created. It is now available to new vendors.');
    }

    public function update(StoreTypeRequest $request, StoreType $storeType): RedirectResponse
    {
        DB::transaction(function () use ($request, $storeType): void {
            $type = StoreType::whereKey($storeType->id)->lockForUpdate()->firstOrFail();
            $before = $type->only(['features', 'is_active']);
            $type->update($request->validated());
            app(AccessService::class)->audit(null, 'store_type.updated', (string) $type->id, ['before' => $before, 'after' => $type->only(['features', 'is_active'])]);
        });

        return back()->with('success', 'Store type updated. Capabilities apply to all stores of this type immediately.');
    }

    public function destroy(StoreType $storeType): RedirectResponse
    {
        app(AccessService::class)->platform('store-types');
        // Archiving preserves all classifications and historical references, even for unused types.
        $storeType->update(['is_active' => false]);
        app(AccessService::class)->audit(null, 'store_type.archived', (string) $storeType->id);

        return back()->with('success', 'Store type archived. Existing stores retain their type and capabilities.');
    }
}
