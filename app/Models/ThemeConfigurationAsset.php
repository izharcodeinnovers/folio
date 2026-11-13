<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeConfigurationAsset extends Model
{
    protected $fillable = ['store_id', 'configuration_id', 'theme_asset_id'];
}
