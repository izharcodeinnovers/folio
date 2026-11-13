<?php

namespace App\Http\Requests;

use App\Services\AccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        app(AccessService::class)->store($this->user(), $this->route('store'), 'catalog');

        return true;
    }

    public function rules(): array
    {
        $store = $this->route('store');
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'alpha_dash', 'max:200', Rule::unique('products')->where('store_id', $store->id)->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:30000'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('store_id', $store->id)],
            'type' => ['required', Rule::in(['physical', 'digital'])],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'featured' => ['boolean'], 'seo_title' => ['nullable', 'string', 'max:200'], 'seo_description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'digital_file' => ['nullable', 'file', 'mimes:pdf,zip,epub,mp3,mp4', 'max:51200'],
            'variants' => ['required', 'array', 'min:1', 'max:100'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['required', 'string', 'max:120'],
            'variants.*.sku' => ['required', 'string', 'max:120', 'distinct'],
            'variants.*.price_minor' => ['required', 'integer', 'min:0', 'max:100000000'],
            'variants.*.weight_grams' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'variants.*.initial_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.reorder_point' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
