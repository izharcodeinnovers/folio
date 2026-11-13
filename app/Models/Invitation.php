<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    use HasFactory;

    protected $table = 'invitations';

    protected $fillable = ['tenant_id', 'email', 'role', 'permissions', 'store_ids', 'token_hash', 'expires_at', 'accepted_at'];

    protected function casts(): array
    {
        return ['permissions' => 'array', 'store_ids' => 'array', 'expires_at' => 'datetime', 'accepted_at' => 'datetime'];
    }
}
