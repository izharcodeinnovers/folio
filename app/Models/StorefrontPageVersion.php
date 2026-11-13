<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorefrontPageVersion extends Model
{
    protected $fillable = ['store_id', 'configuration_id', 'storefront_page_id', 'title', 'slug', 'visibility', 'visible_from', 'seo_title', 'seo_description', 'og_asset_id', 'robots_noindex', 'locale', 'layout_key'];

    protected function casts(): array
    {
        return ['visible_from' => 'datetime', 'robots_noindex' => 'boolean'];
    }

    public function page()
    {
        return $this->belongsTo(StorefrontPage::class, 'storefront_page_id');
    }

    public function configuration()
    {
        return $this->belongsTo(ThemeConfiguration::class, 'configuration_id');
    }

    public function sections()
    {
        return $this->hasMany(PageSection::class, 'page_version_id')->orderBy('position')->orderBy('id');
    }
}
