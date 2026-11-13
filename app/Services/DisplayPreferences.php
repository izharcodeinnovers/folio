<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\Store;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DisplayPreferences
{
    public const LANGUAGES = ['en' => 'English', 'ar' => 'العربية', 'he' => 'עברית'];

    public const CURRENCIES = ['USD', 'EUR', 'GBP', 'INR', 'JPY', 'KWD', 'CAD', 'AUD', 'AED'];

    public function identity(Request $request): ?Model
    {
        if ($request->is('admin/*')) {
            return Auth::guard('platform')->user();
        }

        if (! $request->attributes->get('store_subdomain') || $request->is('vendor/*')) {
            return Auth::guard('web')->user();
        }

        $customer = Auth::guard('customer')->user();
        $store = $request->route('store');
        if (is_string($store)) {
            $store = Store::where('slug', $store)->first();
        }

        return $store instanceof Store && $customer?->store_id === $store->id ? $customer : null;
    }

    /** @return array<string, string> */
    public function rates(): array
    {
        return ['USD' => '1'] + collect(PlatformSetting::current()->exchange_rates ?? [])
            ->filter(fn ($rate, $currency) => in_array($currency, self::CURRENCIES, true) && is_numeric($rate) && (float) $rate > 0)
            ->map(fn ($rate) => (string) $rate)->all();
    }

    /** @return array{language: string, currency: string, direction: string} */
    public function resolve(Request $request): array
    {
        $identity = $this->identity($request);
        $language = $identity?->preferred_language ?? $request->cookie('display_language', 'en');
        $currency = $identity?->preferred_currency ?? $request->cookie('display_currency', 'USD');
        $language = array_key_exists($language, self::LANGUAGES) ? $language : 'en';
        $currency = array_key_exists($currency, $this->rates()) ? $currency : 'USD';

        return ['language' => $language, 'currency' => $currency, 'direction' => in_array($language, ['ar', 'he'], true) ? 'rtl' : 'ltr'];
    }
}
