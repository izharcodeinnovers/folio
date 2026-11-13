<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreTheme extends Model
{
    protected $fillable = ['store_id', 'theme_id', 'name', 'draft_configuration_id', 'installed_by', 'archived_at'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function theme()
    {
        return $this->belongsTo(Theme::class);
    }

    public function configurations()
    {
        return $this->hasMany(ThemeConfiguration::class);
    }

    public function draftConfiguration()
    {
        return $this->belongsTo(ThemeConfiguration::class, 'draft_configuration_id');
    }
}
