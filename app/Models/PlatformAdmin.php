<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class PlatformAdmin extends Authenticatable
{
    use Notifiable;

    protected $table = 'platform_admins';

    protected $fillable = ['name', 'email', 'password', 'role', 'permissions', 'active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'permissions' => 'array', 'active' => 'boolean'];
    }
}
