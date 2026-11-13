<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageRedirect extends Model
{
    protected $fillable = ['store_id', 'configuration_id', 'from_slug', 'target_page_id'];
}
