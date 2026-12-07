<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobDepartment extends Model
{
    protected $table = 'job_departments';

    protected $guarded = [];

    public function jobs() { return $this->hasMany(JobListing::class, 'department_id'); }
}
