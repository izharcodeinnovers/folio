<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavigationMenu extends Model
{
    protected $fillable = ['store_id', 'configuration_id', 'key', 'name', 'placement'];

    protected function casts(): array
    {
        return ['placement' => 'array'];
    }

    public function items()
    {
        return $this->hasMany(NavigationMenuItem::class)->orderBy('position')->orderBy('id');
    }
}
