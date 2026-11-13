<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingInvoice extends Model
{
    use HasFactory;

    protected $table = 'billing_invoices';

    protected $fillable = ['tenant_id', 'subscription_id', 'number', 'currency', 'amount_minor', 'status', 'paid_at', 'receipt_path', 'snapshot', 'settlement_reference', 'rejection_reason'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'snapshot' => 'array'];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
