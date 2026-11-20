<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('manages store attributes and preserves option identity when reordering', function () {
    $fixture = commerceFixture();
    $other = commerceFixture();
    $store = $fixture['store'];
    $other['store']->catalogAttributes()->create(['name' => 'Other finish', 'code' => 'finish', 'type' => 'text']);
    $data = ['name' => 'Finish', 'code' => ' FINISH ', 'type' => 'dropdown', 'active' => true, 'options' => [['label' => 'Matte'], ['label' => 'Gloss']]];
    $this->actingAs($fixture['user']);
    $this->post(route('vendor.attributes.store', $store), $data)->assertSessionHasNoErrors();
    $attribute = $store->catalogAttributes()->where('code', 'finish')->firstOrFail();
    [$matte, $gloss] = $attribute->options;
    $this->get(route('vendor.attributes.create', $store))->assertOk();
    $this->get(route('vendor.attributes.edit', [$store, $attribute]))->assertOk();
    $this->get(route('vendor.attributes.show', [$store, $attribute]))
        ->assertInertia(fn (Assert $page) => $page->where('attribute.values_count', 0)->has('attribute.options', 2));
    $this->post(route('vendor.attributes.store', $store), $data)->assertSessionHasErrors('code');
    $this->patch(route('vendor.attributes.update', [$store, $attribute]), [
        ...$data, 'active' => false,
        'options' => [['id' => $gloss->id, 'label' => 'High gloss'], ['id' => $matte->id, 'label' => 'Matte']],
    ])->assertSessionHasNoErrors();
    expect($attribute->fresh()->options->modelKeys())->toBe([$gloss->id, $matte->id]);
    $this->get(route('vendor.attributes.index', [$store, 'search' => 'finish', 'status' => 'inactive']))
        ->assertInertia(fn (Assert $page) => $page->has('attributes.data', 1)->where('attributes.data.0.id', $attribute->id));
    $this->delete(route('vendor.attributes.destroy', [$store, $attribute]))->assertSessionHasNoErrors();
    $this->assertModelMissing($attribute);
    $this->assertModelMissing($gloss);
});

it('checks catalog permissions and rejects foreign records and options', function () {
    $fixture = commerceFixture();
    $other = commerceFixture();
    $store = $fixture['store'];
    $data = ['name' => 'Color', 'code' => 'color', 'type' => 'dropdown', 'active' => true];
    $attribute = $store->catalogAttributes()->create($data);
    $foreign = $other['store']->catalogAttributes()->create($data);
    $option = $foreign->options()->create(['label' => 'Red', 'sort_order' => 0]);

    $this->actingAs($fixture['user']);
    $this->get(route('vendor.attributes.index', $other['store']))->assertNotFound();
    $this->get(route('vendor.attributes.show', [$store, $foreign]))->assertNotFound();
    $this->delete(route('vendor.attributes.destroy', [$store, $foreign]))->assertNotFound();
    $this->patch(route('vendor.attributes.update', [$store, $attribute]), $data + ['options' => [['id' => $option->id, 'label' => 'Red']]])->assertSessionHasErrors('options.0.label');
    $this->post(route('vendor.attributes.store', $store), $data + ['options' => [['label' => 'Red'], ['label' => 'red']]])->assertSessionHasErrors('options.1.label');
    $this->actingAs(User::factory()->create())->get(route('vendor.attributes.index', $store))->assertNotFound();
    $store->update(['status' => 'suspended']);
    $this->actingAs($fixture['user'])->post(route('vendor.attributes.store', $store), $data)->assertForbidden();
});

it('protects existing values and excludes attribute assignment from product management', function () {
    $fixture = commerceFixture();
    $store = $fixture['store'];
    $product = $fixture['product'];
    $attribute = $store->catalogAttributes()->create(['name' => 'Colors', 'code' => 'colors', 'type' => 'multiselect', 'active' => true]);
    [$red, $green] = $attribute->options()->createMany([['label' => 'Red', 'sort_order' => 0], ['label' => 'Green', 'sort_order' => 1]]);
    $product->attributeValues()->create(['attribute_id' => $attribute->id, 'value' => [$red->id]]);
    $definition = ['name' => 'Colors', 'code' => 'colors', 'type' => 'multiselect', 'active' => true, 'options' => [['id' => $green->id, 'label' => 'Green']]];
    $data = ['name' => $product->name, 'slug' => $product->slug, 'type' => $product->type, 'status' => $product->status, 'variants' => [['id' => $fixture['variant']->id, 'name' => 'Default', 'sku' => $fixture['variant']->sku, 'price_minor' => 1000, 'reorder_point' => 1]]];
    $this->actingAs($fixture['user']);
    $this->delete(route('vendor.attributes.destroy', [$store, $attribute]))->assertSessionHasErrors('attribute');
    $this->patch(route('vendor.attributes.update', [$store, $attribute]), $definition)->assertSessionHasErrors('options');
    $this->patch(route('vendor.attributes.update', [$store, $attribute]), [...$definition, 'type' => 'text', 'options' => []])->assertSessionHasErrors('type');

    $this->get(route('vendor.products.create', $store))
        ->assertInertia(fn (Assert $page) => $page->missing('attributeDefinitions')->missing('attributeValues'));
    $this->get(route('vendor.products.edit', [$store, $product]))
        ->assertInertia(fn (Assert $page) => $page->missing('attributeDefinitions')->missing('attributeValues'));
    $this->post(route('vendor.products.update', [$store, $product]), [
        ...$data,
        'name' => 'Updated product',
        'attribute_values' => json_encode([$attribute->id => [$green->id]]),
    ])->assertSessionHasNoErrors();
    expect($product->fresh()->name)->toBe('Updated product')
        ->and($product->attributeValues()->firstOrFail()->value)->toBe([$red->id]);

    $this->post(route('vendor.products.store', $store), [
        'name' => 'New product', 'slug' => 'new-product', 'type' => 'simple',
        'status' => 'draft', 'sku' => 'NEW-SKU', 'price_minor' => 1000,
        'attribute_values' => json_encode([$attribute->id => [$green->id]]),
    ])->assertSessionHasNoErrors();
    expect($store->products()->where('slug', 'new-product')->firstOrFail()->attributeValues()->exists())->toBeFalse();
});
