<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $table = 'leads';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'utm' => 'array',
        ];
    }

    public function project() { return $this->belongsTo(Project::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function activities() { return $this->hasMany(LeadActivity::class); }
    public function tasks() { return $this->hasMany(LeadTask::class); }
}
