<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $table = 'pages';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'blocks' => 'array',
            'data' => 'array',
            'og_image' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
