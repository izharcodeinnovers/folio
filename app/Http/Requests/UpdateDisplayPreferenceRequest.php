<?php

namespace App\Http\Requests;

use App\Services\DisplayPreferences;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDisplayPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'language' => ['required', Rule::in(array_keys(DisplayPreferences::LANGUAGES))],
            'currency' => ['required', Rule::in(array_keys(app(DisplayPreferences::class)->rates()))],
        ];
    }
}
