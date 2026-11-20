<?php

namespace App\Http\Middleware;

use App\Models\Cart;
use App\Models\PlatformSetting;
use App\Models\Store;
use App\Models\TenantMembership;
use App\Models\Wishlist;
use App\Services\AccessService;
use App\Services\DisplayPreferences;
use App\Services\PublishedThemeResolver;
use App\Services\StoreFeatures;
use App\Services\StoreUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'display' => fn () => [
                ...app(DisplayPreferences::class)->resolve($request),
                'languages' => DisplayPreferences::LANGUAGES,
                'rates' => app(DisplayPreferences::class)->rates(),
                'ratesUpdatedAt' => PlatformSetting::current()->exchange_rates_updated_at?->toIso8601String(),
                'translations' => is_file(resource_path('lang/'.app()->getLocale().'.json')) ? json_decode(file_get_contents(resource_path('lang/'.app()->getLocale().'.json')), true) : [],
                'endpoint' => $request->is('admin/*') ? '/admin/preferences' : ($request->is('vendor/*') && $request->attributes->get('store_subdomain') ? '/vendor/preferences' : '/preferences'),
            ],
            'emailVerificationEnabled' => fn () => PlatformSetting::current()->email_verification_enabled,
            'cartCount' => function () use ($request): int {
                $store = $request->route('store');
                if (! $store instanceof Store || ! $request->routeIs('shop.*', 'customer.*')) {
                    return 0;
                }

                $token = $request->session()->get('cart_token_'.$store->id);
                if (! $token) {
                    return 0;
                }

                return (int) (Cart::where('store_id', $store->id)
                    ->where('token_hash', hash('sha256', $token))
                    ->where('expires_at', '>', now())
                    ->withSum('lines', 'quantity')
                    ->value('lines_sum_quantity') ?? 0);
            },
            'wishlistProductIds' => function () use ($request): array {
                $store = $request->route('store');
                $customer = Auth::guard('customer')->user();
                if (! $store instanceof Store || ! $request->routeIs('shop.*', 'customer.*') || ! $customer || $customer->store_id !== $store->id || $customer->status !== 'active') {
                    return [];
                }

                return Wishlist::where('customer_id', $customer->id)
                    ->pluck('product_id')
                    ->map(fn ($productId) => (int) $productId)
                    ->all();
            },
            'storeFeatures' => fn () => $request->route('store') instanceof Store ? app(StoreFeatures::class)->all($request->route('store')) : null,
            'publishedTheme' => fn () => $request->route('store') instanceof Store && ($request->routeIs('shop.*') || $request->routeIs('customer.*')) ? app(PublishedThemeResolver::class)->presentation($request->route('store')) : null,
            'platformSettings' => fn () => ! $request->attributes->get('store_subdomain') ? PlatformSetting::current()->only(['brand_name', 'support_email']) : null,
            'centralUrl' => app(StoreUrl::class)->central(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'invitationUrl' => fn () => $request->session()->get('invitationUrl'),
                'previewUrl' => fn () => $request->session()->get('previewUrl'),
                'uploadedThemeAssetId' => fn () => $request->session()->get('uploadedThemeAssetId'),
            ],
            'workspaceStores' => fn () => (! $request->attributes->get('store_subdomain') || $request->routeIs('vendor.*')) && Auth::guard('web')->user() ? Store::whereIn('tenant_id', TenantMembership::where('user_id', Auth::guard('web')->user()->id)->where('status', 'active')->select('tenant_id'))->get()->filter(fn ($store) => app(AccessService::class)->membership(Auth::guard('web')->user(), $store))->values()->map(fn ($store) => $store->only('id', 'name', 'slug', 'vendor_url')) : [],
            'storeAccess' => function () use ($request) {
                $store = $request->route('store');
                if (! Auth::guard('web')->user() || ! $store instanceof Store) {
                    return null;
                }
                $member = app(AccessService::class)->membership(Auth::guard('web')->user(), $store);

                return $member ? ['features' => app(StoreFeatures::class)->all($store), 'themeCustomization' => app(StoreFeatures::class)->themeCustomizationEnabled($store), 'role' => $member->role, 'permissions' => $member->permissions ?? AccessService::ROLES[$member->role] ?? []] : null;
            },
            'auth' => [
                'user' => ($request->routeIs('vendor.*') || ! $request->attributes->get('store_subdomain')) ? Auth::guard('web')->user() : null,
                'platform' => $request->is('admin/*') ? Auth::guard('platform')->user() : null,
                'customer' => fn () => ($request->route('store') instanceof Store && Auth::guard('customer')->user()?->store_id === $request->route('store')->id) ? Auth::guard('customer')->user() : null,
            ],
        ];
    }
}
