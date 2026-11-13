<?php

namespace App\Http\Requests;

use App\Services\AccessService;
use App\Services\StoreFeatures;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        app(AccessService::class)->platform('store-types');

        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', 'max:120', Rule::unique('store_types')->ignore($this->route('store_type')?->id)],
            'description' => ['nullable', 'string', 'max:3000'],
            'icon' => ['nullable', Rule::in(['bag', 'box', 'tag', 'globe', 'heart', 'grid'])],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'features' => ['required', 'array:'.implode(',', StoreFeatures::MODULES)],
            ...collect(StoreFeatures::MODULES)->mapWithKeys(fn ($module) => ['features.'.$module => ['required', 'boolean']])->all(),
        ];
    }
}
