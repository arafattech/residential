<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    protected $table = 'team_members';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Frontend::revalidate(['pages']));
        static::deleted(fn () => \App\Support\Frontend::revalidate(['pages']));
    }

    protected function casts(): array
    {
        return [
            'image' => 'array',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }
}
