<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model
{
    use HasFactory;

    protected $table = 'tax_rates';

    protected $fillable = ['store_id', 'name', 'country', 'basis_points', 'inclusive', 'shipping_taxable', 'active'];

    protected function casts(): array
    {
        return ['inclusive' => 'boolean', 'shipping_taxable' => 'boolean', 'active' => 'boolean'];
    }
}
