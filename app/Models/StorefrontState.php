<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorefrontState extends Model
{
    protected $primaryKey = 'store_id';

    public $incrementing = false;

    protected $fillable = ['store_id', 'published_configuration_id', 'generation', 'published_at', 'published_by'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function publishedConfiguration()
    {
        return $this->belongsTo(ThemeConfiguration::class, 'published_configuration_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
