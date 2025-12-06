<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['sender_id', 'message', 'meta'];

    protected $casts = [
        'meta' => 'array',
    ];
}
