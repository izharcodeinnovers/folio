<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = ['brand_name', 'support_email', 'vendor_registration_enabled', 'notifications_enabled', 'email_verification_enabled', 'exchange_rates', 'exchange_rates_updated_at'];

    protected function casts(): array
    {
        return ['exchange_rates' => 'array', 'exchange_rates_updated_at' => 'datetime', 'vendor_registration_enabled' => 'boolean', 'notifications_enabled' => 'boolean', 'email_verification_enabled' => 'boolean'];
    }

    public static function current(): self
    {
        return static::query()->first() ?? new static(['brand_name' => config('app.name'), 'support_email' => config('mail.from.address'), 'vendor_registration_enabled' => true, 'notifications_enabled' => true, 'email_verification_enabled' => true]);
    }
}
