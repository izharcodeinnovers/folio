<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class Customer extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'customers';

    protected $fillable = ['store_id', 'name', 'email', 'password', 'status', 'email_verified_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'email_verified_at' => 'datetime'];
    }

    public function sendEmailVerificationNotification(): void
    {
        if (! PlatformSetting::current()->email_verification_enabled || $this->hasVerifiedEmail()) {
            return;
        }
        $url = URL::temporarySignedRoute('customer.verify', now()->addHour(), ['store' => $this->store->slug, 'customer' => $this->id, 'hash' => sha1($this->email)]);
        NotificationDelivery::create(['store_id' => $this->store_id, 'event_key' => 'customer.verify:'.Str::uuid(), 'recipient' => $this->email, 'subject' => 'Verify your '.$this->store->name.' email', 'body' => 'Verify your email address: '.$url]);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function wishlist(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }
}
