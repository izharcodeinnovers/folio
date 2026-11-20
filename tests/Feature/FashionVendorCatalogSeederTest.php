<?php

use App\Models\Plan;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreType;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Database\Seeders\FashionVendorCatalogSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->withoutVite());

it('seeds a relevant fashion catalog only for the named vendor and preserves merchant edits on rerun', function () {
    Storage::fake('public');
    $vendor = User::factory()->create(['email' => 'izahar@codeinnovers.com']);
    $tenant = Tenant::factory()->create(['owner_user_id' => $vendor->id]);
    $type = StoreType::where('slug', 'fashion')->firstOrFail();
    $store = Store::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $vendor->id, 'store_type_id' => $type->id, 'status' => 'published', 'currency' => 'USD']);
    TenantMembership::create(['tenant_id' => $tenant->id, 'user_id' => $vendor->id, 'role' => 'owner', 'status' => 'active']);
    $plan = Plan::factory()->create();
    Subscription::create(['tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'status' => 'active', 'terms' => $plan->toArray(), 'period_start' => now(), 'period_end' => now()->addMonth()]);
    $men = $store->categories()->create(['name' => 'Men', 'slug' => 'men', 'description' => 'Merchant description', 'active' => true]);
    $store->categories()->create(['name' => 'Women', 'slug' => 'women', 'active' => true]);
    $store->categories()->create(['name' => 'Kids', 'slug' => 'kids', 'active' => true]);
    $otherStore = Store::factory()->create();
    $otherProduct = Product::factory()->create(['store_id' => $otherStore->id, 'slug' => 'ci-fashion-oxford-cotton-shirt']);

    $this->artisan('catalog:seed-samples')->assertSuccessful();

    expect($store->categories()->count())->toBe(5);
    expect($store->products()->count())->toBe(12);
    expect($store->products()->withCount('variants')->get()->sum('variants_count'))->toBe(42);
    expect($men->fresh()->description)->toBe('Merchant description');
    $shirt = $store->products()->where('slug', 'ci-fashion-oxford-cotton-shirt')->firstOrFail();
    $department = $store->catalogAttributes()->where('code', 'sample_department')->firstOrFail();
    $menOption = $department->options()->where('label', 'Men')->firstOrFail();
    expect($shirt->attributeValues()->where('attribute_id', $department->id)->firstOrFail()->value)->toBe($menOption->id);
    expect($shirt->category_id)->toBe($men->id);
    expect($shirt->status)->toBe('published');
    expect($shirt->variants()->where('sku', 'CIF-001-M')->value('price_minor'))->toBe(4900);
    Storage::disk('public')->assertExists($shirt->image_path);
    $this->get(route('shop.product', [$store->slug, $shirt->slug]))->assertOk();

    $shirt->update(['name' => 'Merchant-edited shirt']);
    $shirt->variants()->where('sku', 'CIF-001-M')->update(['price_minor' => 5200]);
    $this->artisan('catalog:seed-samples')->assertSuccessful();

    expect($store->categories()->count())->toBe(5);
    expect($store->products()->count())->toBe(12);
    expect($store->products()->withCount('variants')->get()->sum('variants_count'))->toBe(42);
    expect($shirt->fresh()->name)->toBe('Merchant-edited shirt');
    expect($shirt->variants()->where('sku', 'CIF-001-M')->value('price_minor'))->toBe(5200);
    expect($department->options()->count())->toBe(5);
    expect($store->catalogAttributes()->count())->toBe(6);
    expect($store->products()->withCount('attributeValues')->get()->sum('attribute_values_count'))->toBe(72);
    expect($otherStore->catalogAttributes()->count())->toBe(0);
    expect($otherProduct->fresh()->name)->toBe($otherProduct->name);
});

it('requires the named vendor to own a USD fashion store before writing catalog records', function () {
    expect(fn () => app(FashionVendorCatalogSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'must own a store');

    $vendor = User::factory()->create(['email' => 'izahar@codeinnovers.com']);
    $tenant = Tenant::factory()->create(['owner_user_id' => $vendor->id]);
    $type = StoreType::where('slug', 'fashion')->firstOrFail();
    $store = Store::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $vendor->id, 'store_type_id' => $type->id, 'currency' => 'INR']);

    expect(fn () => app(FashionVendorCatalogSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'using USD prices');
    expect($store->categories()->count())->toBe(0);
    expect($store->products()->count())->toBe(0);
});
