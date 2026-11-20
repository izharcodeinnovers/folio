<?php

namespace App\Models;

use App\Services\StoreUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use HasFactory;

    protected $table = 'stores';

    protected $fillable = ['user_id', 'store_type_id', 'tenant_id', 'name', 'slug', 'status', 'currency', 'currency_exponent', 'locale', 'timezone', 'theme', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    protected $appends = ['storefront_url', 'vendor_url'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getStorefrontUrlAttribute(): string
    {
        return rtrim(app(StoreUrl::class)->for($this), '/');
    }

    public function getVendorUrlAttribute(): string
    {
        return app(StoreUrl::class)->for($this, 'vendor');
    }

    public function hasPublicStorefront(): bool
    {
        return $this->status === 'published' && $this->tenant->status === 'active';
    }

    public function hasPrelaunchPage(): bool
    {
        return $this->status === 'draft' && $this->tenant->status === 'active';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function storeType(): BelongsTo
    {
        return $this->belongsTo(StoreType::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function catalogAttributes(): HasMany
    {
        return $this->hasMany(CatalogAttribute::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function shippingMethods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class);
    }

    public function taxRates(): HasMany
    {
        return $this->hasMany(TaxRate::class);
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(StoreDomain::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function storefrontState()
    {
        return $this->hasOne(StorefrontState::class);
    }

    public function storeThemes()
    {
        return $this->hasMany(StoreTheme::class);
    }

    public function themeConfigurations()
    {
        return $this->hasMany(ThemeConfiguration::class);
    }

    public function storefrontPages()
    {
        return $this->hasMany(StorefrontPage::class);
    }

    public function themeAssets()
    {
        return $this->hasMany(ThemeAsset::class);
    }

    public function themePublications()
    {
        return $this->hasMany(ThemePublication::class);
    }
}
