<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageSection extends Model
{
    protected $fillable = ['store_id', 'configuration_id', 'page_version_id', 'section_template_id', 'stable_key', 'position', 'enabled', 'visible_from', 'visible_until', 'settings', 'source', 'responsive'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'visible_from' => 'datetime', 'visible_until' => 'datetime', 'settings' => 'array', 'source' => 'array', 'responsive' => 'array'];
    }

    public function template()
    {
        return $this->belongsTo(SectionTemplate::class, 'section_template_id');
    }

    public function pageVersion()
    {
        return $this->belongsTo(StorefrontPageVersion::class, 'page_version_id');
    }
}
