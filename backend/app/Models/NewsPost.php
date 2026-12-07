<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsPost extends Model
{
    protected $table = 'news_posts';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'header_image' => 'array',
            'extras' => 'array',
            'og_image' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
