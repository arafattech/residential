<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsPost extends Model
{
    use \App\Models\Concerns\RemembersSlug;

    public static function publicPrefix(): string
    {
        return '/news-events';
    }

    protected $table = 'news_posts';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Frontend::revalidate(['news']));
        static::deleted(fn () => \App\Support\Frontend::revalidate(['news']));
    }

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
