<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $fillable = ['store_id', 'customer_id', 'checkout_quote_id', 'coupon_id', 'number', 'access_token_hash', 'idempotency_key', 'request_hash', 'email', 'customer_name', 'address', 'currency', 'subtotal_minor', 'discount_minor', 'shipping_minor', 'tax_minor', 'total_minor', 'pricing_snapshot', 'status', 'payment_status', 'payment_method', 'fulfillment_status', 'reservation_expires_at', 'paid_at'];

    protected $hidden = ['access_token_hash', 'request_hash', 'idempotency_key'];

    protected function casts(): array
    {
        return ['address' => 'array', 'pricing_snapshot' => 'array', 'paid_at' => 'datetime', 'reservation_expires_at' => 'datetime'];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderStatusEvent::class);
    }
}
