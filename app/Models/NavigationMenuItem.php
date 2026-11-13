<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavigationMenuItem extends Model
{
    protected $fillable = ['store_id', 'configuration_id', 'navigation_menu_id', 'parent_id', 'label', 'position', 'enabled', 'target_type', 'target', 'open_in_new_tab'];

    protected function casts(): array
    {
        return ['parent_id' => 'integer', 'enabled' => 'boolean', 'open_in_new_tab' => 'boolean', 'target' => 'array'];
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }
}
