<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeConfiguration extends Model
{
    protected $fillable = ['store_id', 'store_theme_id', 'revision', 'schema_version', 'state', 'tokens', 'system_layouts', 'manifest', 'content_hash', 'lock_version', 'base_configuration_id', 'created_by', 'sealed_by', 'sealed_at'];

    protected function casts(): array
    {
        return ['tokens' => 'array', 'system_layouts' => 'array', 'manifest' => 'array', 'sealed_at' => 'datetime'];
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function installation()
    {
        return $this->belongsTo(StoreTheme::class, 'store_theme_id');
    }

    public function pages()
    {
        return $this->hasMany(StorefrontPageVersion::class, 'configuration_id');
    }

    public function menus()
    {
        return $this->hasMany(NavigationMenu::class, 'configuration_id');
    }

    public function redirects()
    {
        return $this->hasMany(PageRedirect::class, 'configuration_id');
    }

    public function assets()
    {
        return $this->belongsToMany(ThemeAsset::class, 'theme_configuration_assets', 'configuration_id', 'theme_asset_id')->withTimestamps();
    }
}
