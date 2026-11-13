<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $fillable = ['theme_family_id', 'version', 'name', 'renderer_key', 'schema_version', 'default_tokens', 'default_blueprint', 'preview_asset_path', 'status', 'released_at'];

    protected function casts(): array
    {
        return ['default_tokens' => 'array', 'default_blueprint' => 'array', 'released_at' => 'datetime'];
    }

    /** @return array<string, mixed> */
    public function sectionDefaults(SectionTemplate $template): array
    {
        $preset = collect($this->default_blueprint['home'] ?? [])
            ->first(fn ($section) => is_array($section) && ($section['key'] ?? null) === $template->key);

        return array_replace($template->default_settings ?? [], $preset['settings'] ?? []);
    }

    public function family()
    {
        return $this->belongsTo(ThemeFamily::class, 'theme_family_id');
    }

    public function storeTypes()
    {
        return $this->belongsToMany(StoreType::class, 'theme_store_type');
    }

    public function sectionTemplates()
    {
        return $this->belongsToMany(SectionTemplate::class, 'theme_section_template')->withPivot('allowed_layouts');
    }

    public function installations()
    {
        return $this->hasMany(StoreTheme::class);
    }
}
