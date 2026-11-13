<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderStatusEvent extends Model
{
    use HasFactory;

    protected $table = 'order_status_events';

    protected $fillable = ['order_id', 'action', 'message', 'actor'];
}
