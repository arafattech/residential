<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectStatus extends Model
{
    protected $table = 'project_statuses';

    protected $guarded = [];

    public function projects() { return $this->hasMany(Project::class, 'status_id'); }
}
