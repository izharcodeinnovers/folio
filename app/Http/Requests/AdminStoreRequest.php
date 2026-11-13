<?php

namespace App\Http\Requests;

use App\Services\AccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        app(AccessService::class)->platform('stores');

        return true;
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:160', 'store_type_id' => ['required', 'integer', Rule::exists('store_types', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $this->route('store')->store_type_id))], 'status' => 'required|in:draft,published,maintenance,suspended,archived', 'tenant_status' => 'required|in:active,suspended', 'reason' => 'required|string|min:3|max:2000', 'user_id' => 'prohibited', 'slug' => 'prohibited', 'settings' => 'required|array:support_email,phone,address,about', 'settings.support_email' => 'nullable|email|max:200', 'settings.phone' => 'nullable|string|max:40', 'settings.address' => 'nullable|string|max:1000', 'settings.about' => 'nullable|string|max:5000'];
    }
}
