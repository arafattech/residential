<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobApplication extends Model
{
    protected $table = 'job_applications';

    protected $guarded = [];

    public function job() { return $this->belongsTo(JobListing::class, 'job_listing_id'); }
}
