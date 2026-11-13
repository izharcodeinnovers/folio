<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_logs';

    protected $fillable = ['tenant_id', 'store_id', 'actor', 'action', 'subject', 'changes'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }
}
