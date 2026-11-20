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
        $direct = in_array($this->input('type'), ['simple', 'downloadable', 'virtual'], true);
        $hasVariants = in_array($this->input('type'), ['configurable', 'physical', 'digital'], true);

        return [
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'alpha_dash', 'max:200', Rule::unique('products')->where('store_id', $store->id)->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:30000'],
            'category_ids' => ['sometimes', 'array', 'max:100'],
            'category_ids.*' => ['required', 'integer', 'distinct', Rule::exists('categories', 'id')->where('store_id', $store->id)],
            'type' => ['required', Rule::in(['simple', 'configurable', 'downloadable', 'virtual', 'physical', 'digital'])],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'sku' => [Rule::requiredIf($direct), Rule::prohibitedIf($hasVariants), 'nullable', 'string', 'max:120', Rule::unique('products', 'sku')->where('store_id', $store->id)->ignore($product?->id)],
            'price_minor' => [Rule::requiredIf($direct), Rule::prohibitedIf($hasVariants), 'nullable', 'integer', 'min:0', 'max:100000000'],
            'weight_grams' => [Rule::prohibitedIf($this->input('type') !== 'simple'), 'nullable', 'integer', 'min:1', 'max:10000000'],
            'initial_stock' => [Rule::prohibitedIf($this->input('type') !== 'simple' || $product?->type === 'simple'), 'nullable', 'integer', 'min:0', 'max:1000000'],
            'reorder_point' => [Rule::prohibitedIf($this->input('type') !== 'simple'), 'nullable', 'integer', 'min:0', 'max:1000000'],
            'featured' => ['boolean'], 'seo_title' => ['nullable', 'string', 'max:200'], 'seo_description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'digital_file' => [Rule::prohibitedIf(! in_array($this->input('type'), ['digital', 'downloadable'], true)), 'nullable', 'file', 'mimes:pdf,zip,epub,mp3,mp4', 'max:51200'],
            'variants' => [Rule::requiredIf($hasVariants), 'array', 'min:1', 'max:100', Rule::prohibitedIf($direct)],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.active' => ['sometimes', 'boolean'],
            'variants.*.name' => ['required', 'string', 'max:120'],
            'variants.*.sku' => ['required', 'string', 'max:120', 'distinct'],
            'variants.*.price_minor' => ['required', 'integer', 'min:0', 'max:100000000'],
            'variants.*.weight_grams' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'variants.*.initial_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.reorder_point' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
