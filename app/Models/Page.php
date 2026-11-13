<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    use HasFactory;

    protected $table = 'pages';

    protected $fillable = ['store_id', 'title', 'slug', 'type', 'body', 'status', 'locale', 'published_at', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class);
    }
}
