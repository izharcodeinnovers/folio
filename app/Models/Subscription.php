<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use HasFactory;

    protected $table = 'subscriptions';

    protected $fillable = ['tenant_id', 'plan_id', 'previous_subscription_id', 'intent', 'status', 'terms', 'period_start', 'period_end', 'cancel_at_period_end'];

    public function scopeEffective(Builder $query): Builder
    {
        return $query->whereIn('status', ['active', 'trialing', 'scheduled'])
            ->where('period_end', '>', now())
            ->where(fn (Builder $query) => $query->where('period_start', '<=', now())
                ->orWhere(fn (Builder $query) => $query->whereNull('period_start')->whereIn('status', ['active', 'trialing'])));
    }

    protected function casts(): array
    {
        return ['terms' => 'array', 'period_start' => 'datetime', 'period_end' => 'datetime', 'cancel_at_period_end' => 'boolean'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }
}
