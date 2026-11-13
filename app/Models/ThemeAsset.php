<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ThemeAsset extends Model
{
    use SoftDeletes;

    protected $fillable = ['store_id', 'uuid', 'disk', 'original_path', 'original_name', 'mime_type', 'bytes', 'width', 'height', 'checksum', 'alt_text', 'uploaded_by', 'processing_status', 'failure_code'];

    public function variants()
    {
        return $this->hasMany(ThemeAssetVariant::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
