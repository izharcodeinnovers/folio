<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use HasFactory;

    protected $table = 'support_tickets';

    protected $fillable = ['tenant_id', 'store_id', 'customer_id', 'user_id', 'subject', 'priority', 'status', 'body'];

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class);
    }
}
