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

    /**
     * Is the job on the website, and if not, why. The website shows a job only when it is switched on,
     * its deadline has not passed and its publish date has come.
     *
     * @return array{0: string, 1: string, 2: string} label, badge colour, reason
     */
    public function websiteState(): array
    {
        if (! $this->is_open) {
            return ['Hidden', 'gray', 'Switched off (Open is off).'];
        }
        if ($this->deadline && $this->deadline->lt(now()->startOfDay())) {
            return ['Deadline passed', 'danger', 'Deadline was '.$this->deadline->format('d M Y').'. Move the deadline to a later date (or clear it) to show the job.'];
        }
        if ($this->published_at && $this->published_at->isFuture()) {
            return ['Scheduled', 'warning', 'Shows from '.$this->published_at->format('d M Y').'.'];
        }

        return ['Visible', 'success', 'Shown on the Careers page.'];
    }

    public function department() { return $this->belongsTo(JobDepartment::class, 'department_id'); }
    public function applications() { return $this->hasMany(JobApplication::class, 'job_listing_id'); }
    public function type() { return $this->belongsTo(JobType::class, 'job_type_id'); }
}
