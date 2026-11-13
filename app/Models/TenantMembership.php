<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantMembership extends Model
{
    use HasFactory;

    protected $table = 'tenant_memberships';

    protected $fillable = ['tenant_id', 'user_id', 'role', 'permissions', 'store_ids', 'status'];

    protected function casts(): array
    {
        return ['permissions' => 'array', 'store_ids' => 'array'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
