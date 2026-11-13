<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificationDelivery extends Model
{
    use HasFactory;

    protected $table = 'notification_deliveries';

    protected $fillable = ['store_id', 'campaign_id', 'newsletter_subscriber_id', 'event_key', 'recipient', 'subject', 'body', 'status', 'error'];
}
