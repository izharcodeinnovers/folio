<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckoutQuote extends Model
{
    use HasFactory;

    protected $table = 'checkout_quotes';

    protected $fillable = ['store_id', 'cart_id', 'cart_revision', 'token', 'snapshot', 'expires_at'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'expires_at' => 'datetime'];
    }
}
