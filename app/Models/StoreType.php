<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreType extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'icon', 'features', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['features' => 'array', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }
}
