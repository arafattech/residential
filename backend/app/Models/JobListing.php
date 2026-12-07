<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobListing extends Model
{
    protected $table = 'jobs_listings';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'is_open' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function department() { return $this->belongsTo(JobDepartment::class, 'department_id'); }
    public function type() { return $this->belongsTo(JobType::class, 'job_type_id'); }
}
