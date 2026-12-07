<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobListing extends Model
{
    use \App\Models\Concerns\RemembersSlug;

    public static function publicPrefix(): string
    {
        return '/career';
    }

    protected $table = 'jobs_listings';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Frontend::revalidate(['jobs']));
        static::deleted(fn () => \App\Support\Frontend::revalidate(['jobs']));
    }

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'is_open' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function department() { return $this->belongsTo(JobDepartment::class, 'department_id'); }
    public function applications() { return $this->hasMany(JobApplication::class, 'job_listing_id'); }
    public function type() { return $this->belongsTo(JobType::class, 'job_type_id'); }
}
