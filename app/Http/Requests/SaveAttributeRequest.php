<?php

namespace App\Http\Requests;

use App\Models\CatalogAttribute;
use App\Services\AccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $store = $this->route('store');
        app(AccessService::class)->store($this->user(), $store, 'catalog');
        abort_if($this->route('attribute') && $this->route('attribute')->store_id !== $store->id, 404);

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtolower(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $hasOptions = in_array($this->input('type'), CatalogAttribute::OPTION_TYPES, true);

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:64', 'regex:/\A[a-z][a-z0-9_]*\z/'],
            'type' => ['required', Rule::in(CatalogAttribute::TYPES)],
            'active' => ['required', 'boolean'],
            'options' => $hasOptions ? ['required', 'array', 'list', 'min:1', 'max:100'] : ['prohibited'],
            'options.*' => ['required', 'array:id,label'],
            'options.*.id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'options.*.label' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
        ];
    }
}
