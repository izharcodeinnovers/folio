<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorefrontPage extends Model
{
    protected $fillable = ['store_id', 'stable_key', 'kind', 'legacy_page_id', 'created_by', 'archived_at'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function versions()
    {
        return $this->hasMany(StorefrontPageVersion::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
