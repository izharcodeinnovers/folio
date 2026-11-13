<?php

namespace App\Http\Requests;

use App\Services\AccessService;
use App\Services\StoreFeatures;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePlanTierRequest extends FormRequest
{
    public function authorize(): bool
    {
        app(AccessService::class)->platform('billing');

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'monthly_amount_minor' => ['required', 'integer', 'min:0', 'max:100000000'],
            'yearly_amount_minor' => ['required', 'integer', 'min:0', 'max:100000000'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:90'],
            'product_limit' => ['required', 'integer', 'min:0', 'max:1000000'],
            'order_limit' => ['required', 'integer', 'min:0', 'max:10000000'],
            'staff_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'active' => ['required', 'boolean'],
            'features' => ['required', 'array:'.implode(',', StoreFeatures::MODULES)],
            ...collect(StoreFeatures::MODULES)->mapWithKeys(fn (string $module): array => ['features.'.$module => ['required', 'boolean']])->all(),
        ];
    }
}
