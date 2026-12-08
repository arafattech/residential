<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use \App\Models\Concerns\RemembersSlug;

    public static function publicPrefix(): string
    {
        return '/projects';
    }

    protected $table = 'projects';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'thumbnail' => 'array',
            'og_image' => 'array',
            'sections' => 'array',
            'sold_out' => 'boolean',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    protected static function booted(): void
    {
        $changed = fn () => \App\Support\Frontend::revalidate(['projects']);
        static::saved($changed);
        static::deleted($changed);
    }

    /** Visible on the public site. */
    public function scopePublished($query)
    {
        return $query->where('is_published', true)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function status() { return $this->belongsTo(ProjectStatus::class, 'status_id'); }
    public function location() { return $this->belongsTo(Location::class); }
    public function leads() { return $this->hasMany(Lead::class); }
}
