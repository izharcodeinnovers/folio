<?php

namespace App\Http\Requests;

use App\Services\AccessService;
use Illuminate\Foundation\Http\FormRequest;

class AdminSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        app(AccessService::class)->platform('operations');

        return true;
    }

    public function rules(): array
    {
        return ['exchange_rates' => ['sometimes', 'array:USD,EUR,GBP,INR,JPY,KWD,CAD,AUD,AED'], 'exchange_rates.USD' => ['required_with:exchange_rates', 'numeric', 'in:1'], 'exchange_rates.*' => ['required', 'numeric', 'gt:0', 'max:1000000', 'regex:/^\d+(\.\d{1,12})?$/'], 'brand_name' => ['required', 'string', 'max:120'], 'support_email' => ['required', 'email', 'max:255'], 'vendor_registration_enabled' => ['required', 'boolean'], 'notifications_enabled' => ['required', 'boolean'], 'email_verification_enabled' => ['sometimes', 'boolean']];
    }
}
