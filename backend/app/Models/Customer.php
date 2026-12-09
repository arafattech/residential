<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Customer extends Model
{
    use LogsActivity;

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'email', 'phone', 'project_id', 'notes'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('customer');
    }

    public function lead() { return $this->belongsTo(Lead::class); }
    public function project() { return $this->belongsTo(Project::class); }
    public function convertedBy() { return $this->belongsTo(User::class, 'converted_by'); }
}
