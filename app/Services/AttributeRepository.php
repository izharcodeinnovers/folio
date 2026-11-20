<?php

namespace App\Services;

use App\Models\CatalogAttribute;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttributeRepository
{
    public function save(Store $store, ?CatalogAttribute $attribute, array $data): CatalogAttribute
    {
        return DB::transaction(function () use ($store, $attribute, $data): CatalogAttribute {
            Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $attributes = $store->catalogAttributes();
            if ($attribute) {
                $attribute = $attributes->findOrFail($attribute->id);
            }

            if ($store->catalogAttributes()->where('code', $data['code'])->when($attribute, fn ($query) => $query->whereKeyNot($attribute->id))->exists()) {
                throw ValidationException::withMessages(['code' => 'This attribute code already exists in your store.']);
            }

            $options = $data['options'] ?? [];
            $existing = $attribute?->options()->get()->toBase()->keyBy('id') ?? collect();
            $kept = [];
            foreach ($options as $index => $option) {
                if (isset($option['id'])) {
                    if (! $existing->has($option['id'])) {
                        throw ValidationException::withMessages(["options.{$index}.label" => 'This option is no longer available. Reload the page and try again.']);
                    }
                    $kept[] = $option['id'];
                }
            }

            $removed = $existing->except($kept)->keys();
            if ($attribute && $attribute->type !== $data['type'] && $attribute->values()->exists()) {
                throw ValidationException::withMessages(['type' => 'Clear saved product values before changing this field type.']);
            }
            if ($attribute && $removed->isNotEmpty() && $attribute->values()->where(function (Builder $query) use ($removed): void {
                foreach ($removed as $id) {
                    $query->orWhereJsonContains('value', $id);
                }
            })->exists()) {
                throw ValidationException::withMessages(['options' => 'Clear saved product selections before removing an option in use.']);
            }

            $definition = Arr::except($data, ['options']);
            if ($attribute) {
                $attribute->update($definition);
            } else {
                $attribute = $attributes->create($definition);
            }

            if ($removed->isNotEmpty()) {
                $attribute->options()->whereKey($removed->all())->delete();
            }
            foreach ($options as $index => $option) {
                $details = ['label' => $option['label'], 'sort_order' => $index];
                if (isset($option['id'])) {
                    $existing->get($option['id'])->update($details);
                } else {
                    $attribute->options()->create($details);
                }
            }

            return $attribute;
        }, 3);
    }

    public function delete(Store $store, CatalogAttribute $attribute): void
    {
        DB::transaction(function () use ($store, $attribute): void {
            Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            $attribute = $store->catalogAttributes()->findOrFail($attribute->id);
            if ($attribute->values()->exists()) {
                throw ValidationException::withMessages(['attribute' => 'This attribute has saved product values. Deactivate it to hide it from product forms.']);
            }

            $attribute->delete();
        }, 3);
    }
}
