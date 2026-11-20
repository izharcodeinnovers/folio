<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderLine extends Model
{
    use HasFactory;

    protected $table = 'order_lines';

    protected $fillable = ['order_id', 'product_variant_id', 'product_id', 'name', 'sku', 'type', 'digital_path', 'quantity', 'fulfilled_quantity', 'returned_quantity', 'price_minor', 'options', 'download_limit', 'download_expires_at'];

    protected $hidden = ['digital_path'];

    protected function casts(): array
    {
        return ['options' => 'array', 'download_expires_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
