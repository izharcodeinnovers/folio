<?php

namespace App\Http\Requests;

use App\Services\AccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminGatewayRequest extends FormRequest
{
    public function authorize(): bool
    {
        app(AccessService::class)->platform('billing');

        return true;
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:120', 'provider' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', 'max:80'], 'environment' => ['required', Rule::in(['sandbox', 'live'])], 'api_key' => [$this->route('gateway') ? 'nullable' : 'required', 'string', 'max:2000'], 'webhook_secret' => 'nullable|string|max:2000', 'active' => ['prohibited'], 'store_id' => ['prohibited']];
    }
}
