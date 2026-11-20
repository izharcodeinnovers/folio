<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Support\Collection;
use RuntimeException;

class FashionSampleAttributes
{
    private const DEFINITIONS = [
        'color' => ['Color', 'text'],
        'care' => ['Care instructions', 'textarea'],
        'department' => ['Department', 'dropdown', ['Men', 'Women', 'Kids', 'Footwear', 'Bags & Accessories']],
        'occasion' => ['Occasion', 'multiselect', ['Everyday', 'Weekend', 'Work']],
        'one_size' => ['One size', 'boolean'],
        'weight' => ['Item weight (g)', 'number'],
    ];

    public function definitions(Store $store): Collection
    {
        $attributes = collect();
        foreach (self::DEFINITIONS as $key => $definition) {
            [$name, $type] = $definition;
            $attribute = $store->catalogAttributes()->firstOrCreate(
                ['code' => 'sample_'.$key],
                ['name' => $name, 'type' => $type, 'active' => true],
            );
            if ($attribute->type !== $type) {
                throw new RuntimeException("The sample attribute {$attribute->code} uses an incompatible field type.");
            }

            foreach ($definition[2] ?? [] as $position => $label) {
                $attribute->options()->firstOrCreate(['label' => $label], ['sort_order' => $position]);
            }
            $attributes->put($key, $attribute->load('options'));
        }

        return $attributes;
    }

    public function assign(Product $product, Collection $attributes, array $sample, string $department): void
    {
        $sentences = explode('. ', $sample['description']);
        $occasions = ['Everyday', $department === 'Men' ? 'Work' : 'Weekend'];
        $values = [
            'color' => $sample['color'],
            'care' => end($sentences),
            'department' => $attributes['department']->options->firstWhere('label', $department)->id,
            'occasion' => $attributes['occasion']->options->whereIn('label', $occasions)->pluck('id')->values()->all(),
            'one_size' => $sample['sizes'] === ['OS'],
            'weight' => (string) $sample['weight_grams'],
        ];

        foreach ($values as $key => $value) {
            $product->attributeValues()->firstOrCreate(['attribute_id' => $attributes[$key]->id], ['value' => $value]);
        }
    }
}
