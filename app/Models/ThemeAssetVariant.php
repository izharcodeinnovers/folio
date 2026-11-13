<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeAssetVariant extends Model
{
    protected $fillable = ['store_id', 'theme_asset_id', 'variant_key', 'path', 'mime_type', 'bytes', 'width', 'height', 'checksum'];
}
