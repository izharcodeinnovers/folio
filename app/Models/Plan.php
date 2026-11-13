<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory;

    protected $table = 'plans';

    protected $fillable = ['tier', 'features', 'name', 'code', 'version', 'amount_minor', 'currency', 'interval', 'trial_days', 'entitlements', 'active'];

    protected function casts(): array
    {
        return ['features' => 'array', 'entitlements' => 'array', 'active' => 'boolean'];
    }
}
