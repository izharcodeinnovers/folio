<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SectionTemplate extends Model
{
    protected $fillable = ['key', 'version', 'name', 'description', 'renderer_key', 'schema_version', 'field_schema', 'default_settings', 'supported_page_kinds', 'required_modules', 'status'];

    protected function casts(): array
    {
        return ['field_schema' => 'array', 'default_settings' => 'array', 'supported_page_kinds' => 'array', 'required_modules' => 'array'];
    }

    public function storeTypes()
    {
        return $this->belongsToMany(StoreType::class, 'section_template_store_type');
    }

    public function themes()
    {
        return $this->belongsToMany(Theme::class, 'theme_section_template')->withPivot('allowed_layouts');
    }
}
