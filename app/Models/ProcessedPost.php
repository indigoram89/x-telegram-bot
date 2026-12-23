<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcessedPost extends Model
{
    protected $fillable = [
        'x_post_id',
        'author_username',
        'author_name',
        'content',
        'media_urls',
        'x_created_at',
        'telegram_sent_at',
        'telegram_message_id',
    ];

    protected $casts = [
        'media_urls' => 'array',
        'x_created_at' => 'datetime',
        'telegram_sent_at' => 'datetime',
    ];
}
