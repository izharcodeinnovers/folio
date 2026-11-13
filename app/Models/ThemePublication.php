<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemePublication extends Model
{
    protected $fillable = ['store_id', 'configuration_id', 'previous_configuration_id', 'idempotency_key', 'action', 'actor_user_id', 'reason'];

    public function configuration()
    {
        return $this->belongsTo(ThemeConfiguration::class);
    }
}
