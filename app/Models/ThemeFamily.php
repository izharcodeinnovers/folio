<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeFamily extends Model
{
    protected $fillable = ['slug', 'name', 'description', 'preview_asset_path', 'is_available'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
    }

    public function themes()
    {
        return $this->hasMany(Theme::class);
    }
}
