<?php

namespace App\Http\Requests;

use App\Rules\StoreSlug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email'))), 'slug' => mb_strtolower(trim((string) $this->input('slug')))]);
    }

    public function rules(): array
    {
        $existing = $this->user('web');

        return [
            'name' => [$existing ? 'exclude' : 'required', 'string', 'max:120'],
            'email' => [$existing ? 'exclude' : 'required', 'email', 'max:255', Rule::unique('users')],
            'password' => [$existing ? 'exclude' : 'required', 'confirmed', Password::min(6), 'max:255'],
            'store_name' => ['required', 'string', 'max:160'],
            'store_type_id' => ['required', 'integer', Rule::exists('store_types', 'id')->where('is_active', true)],
            'theme_id' => ['nullable', 'integer', Rule::exists('themes', 'id')],
            'slug' => ['required', new StoreSlug, Rule::unique('stores', 'slug')],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
