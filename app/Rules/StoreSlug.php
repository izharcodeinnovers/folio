<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreSlug implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $value)) {
            $fail('Use 1–63 lowercase letters, numbers, or internal hyphens for the subdomain.');
        } elseif (in_array($value, config('tenancy.reserved_slugs'), true)) {
            $fail('This subdomain is reserved. Please choose another.');
        }
    }
}
