<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAttributeRequest;
use App\Models\CatalogAttribute;
use App\Models\Store;
use App\Services\AccessService;
use App\Services\AttributeRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorAttributeController extends Controller
{
    public function __construct(private AccessService $access, private AttributeRepository $attributes) {}

    public function index(Request $request, Store $store): Response
    {
        $this->access->store($request->user(), $store, 'catalog', false);
        $search = trim($request->string('search')->substr(0, 120)->toString());
        $status = $request->query('status');
        $status = in_array($status, ['active', 'inactive'], true) ? $status : '';

        return Inertia::render('Vendor/Attributes/Index', [
            'store' => $store,
            'filters' => ['search' => $search, 'status' => $status],
            'attributes' => $store->catalogAttributes()
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%')))
                ->when($status !== '', fn ($query) => $query->where('active', $status === 'active'))
                ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request, Store $store): Response
    {
        $this->access->store($request->user(), $store, 'catalog');

        return Inertia::render('Vendor/Attributes/Edit', ['store' => $store, 'attribute' => null]);
    }

    public function store(SaveAttributeRequest $request, Store $store): RedirectResponse
    {
        $attribute = $this->attributes->save($store, null, $request->validated());
        $this->access->audit($store, 'attribute.created', "attribute:{$attribute->id}");

        return redirect()->route('vendor.attributes.show', [$store, $attribute])->with('success', 'Attribute created.');
    }

    public function show(Request $request, Store $store, CatalogAttribute $attribute): Response
    {
        $this->access->store($request->user(), $store, 'catalog', false);
        abort_unless($attribute->store_id === $store->id, 404);

        return Inertia::render('Vendor/Attributes/Show', ['store' => $store, 'attribute' => $attribute->load('options')->loadCount('values')]);
    }

    public function edit(Request $request, Store $store, CatalogAttribute $attribute): Response
    {
        $this->access->store($request->user(), $store, 'catalog');
        abort_unless($attribute->store_id === $store->id, 404);

        return Inertia::render('Vendor/Attributes/Edit', ['store' => $store, 'attribute' => $attribute->load('options')->loadCount('values')]);
    }

    public function update(SaveAttributeRequest $request, Store $store, CatalogAttribute $attribute): RedirectResponse
    {
        $this->attributes->save($store, $attribute, $request->validated());
        $this->access->audit($store, 'attribute.updated', "attribute:{$attribute->id}");

        return redirect()->route('vendor.attributes.show', [$store, $attribute])->with('success', 'Attribute updated.');
    }

    public function destroy(Request $request, Store $store, CatalogAttribute $attribute): RedirectResponse
    {
        $this->access->store($request->user(), $store, 'catalog');
        abort_unless($attribute->store_id === $store->id, 404);
        $this->attributes->delete($store, $attribute);
        $this->access->audit($store, 'attribute.deleted', "attribute:{$attribute->id}");

        return redirect()->route('vendor.attributes.index', $store)->with('success', 'Attribute deleted.');
    }
}
