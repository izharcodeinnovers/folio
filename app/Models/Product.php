<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'products';

    protected $fillable = ['store_id', 'category_id', 'name', 'slug', 'description', 'type', 'status', 'sku', 'price_minor', 'weight_grams', 'on_hand', 'reserved', 'reorder_point', 'image_path', 'digital_path', 'featured', 'seo_title', 'seo_description', 'sample_theme_id'];

    protected $hidden = ['digital_path', 'sample_theme_id'];

    protected $appends = ['has_download'];

    public function getHasDownloadAttribute(): bool
    {
        return (bool) $this->digital_path;
    }

    protected function casts(): array
    {
        return ['featured' => 'boolean'];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function directOrderLines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function orderLines(): HasManyThrough
    {
        return $this->hasManyThrough(OrderLine::class, ProductVariant::class, 'product_id', 'product_variant_id');
    }

    public function scopeVisibleOnStorefront(Builder $query): Builder
    {
        return $query->where('status', 'published')->where(function (Builder $products): void {
            $products->whereIn('type', ['simple', 'downloadable', 'virtual'])
                ->orWhereHas('variants', fn (Builder $variants) => $variants->where('active', true));
        });
    }
}
