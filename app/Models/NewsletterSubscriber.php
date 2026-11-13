<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsletterSubscriber extends Model
{
    use HasFactory;

    protected $hidden = ['unsubscribe_hash'];

    protected $table = 'newsletter_subscribers';

    protected $fillable = ['store_id', 'email', 'status', 'consent_version', 'consented_at', 'unsubscribe_hash'];

    protected function casts(): array
    {
        return ['consented_at' => 'datetime'];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
