<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use HasFactory;

    protected $table = 'faqs';

    protected $fillable = ['store_id', 'question', 'answer', 'position', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
