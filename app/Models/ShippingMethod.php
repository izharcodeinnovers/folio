<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingMethod extends Model
{
    use HasFactory;

    protected $table = 'shipping_methods';

    protected $fillable = ['store_id', 'name', 'charge_type', 'rate_minor', 'free_above_minor', 'countries', 'delivery_estimate', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
