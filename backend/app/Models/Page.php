<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $table = 'pages';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Frontend::revalidate(['pages']));
        static::deleted(fn () => \App\Support\Frontend::revalidate(['pages']));
    }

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
