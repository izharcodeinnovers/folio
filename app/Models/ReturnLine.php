<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnLine extends Model
{
    use HasFactory;

    protected $table = 'return_lines';

    protected $fillable = ['return_request_id', 'order_line_id', 'quantity', 'restocked'];

    protected function casts(): array
    {
        return ['restocked' => 'boolean'];
    }
}
