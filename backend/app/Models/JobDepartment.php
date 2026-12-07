<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobDepartment extends Model
{
    protected $table = 'job_departments';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Frontend::revalidate(['jobs']));
        static::deleted(fn () => \App\Support\Frontend::revalidate(['jobs']));
    }

    public function jobs() { return $this->hasMany(JobListing::class, 'department_id'); }
}
