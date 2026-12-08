<?php

namespace App\Models;

use App\Support\Crm;
use App\Support\LeadAssigner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Lead extends Model
{
    use LogsActivity;

    protected $table = 'leads';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'utm' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Every way a lead is born (website forms, project inquiry, admin) gets the round-robin owner.
        static::created(fn (Lead $lead) => LeadAssigner::autoAssign($lead));

        // Status and owner changes are written into the lead timeline.
        static::updated(function (Lead $lead) {
            $by = auth()->id();
            if ($lead->wasChanged('status')) {
                $lead->activities()->create([
                    'user_id' => $by, 'type' => 'status_change',
                    'body' => (Crm::STATUSES[$lead->getOriginal('status')] ?? $lead->getOriginal('status')).' → '.(Crm::STATUSES[$lead->status] ?? $lead->status),
                ]);
            }
            if ($lead->wasChanged('assigned_to')) {
                $lead->activities()->create([
                    'user_id' => $by, 'type' => 'note',
                    'body' => 'Assigned to '.($lead->assignee?->name ?? 'nobody'),
                ]);
                if ($lead->assignee && $lead->assigned_to !== $by) {
                    LeadAssigner::notify($lead, $lead->assignee);
                }
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['type', 'name', 'status', 'assigned_to', 'phone', 'email', 'project_id'])->logOnlyDirty()->dontSubmitEmptyLogs()->useLogName('lead');
    }

    /** Managers and admins see everything; a Sales Agent only their own leads. */
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        return Crm::seesAll($user) ? $q : $q->where('assigned_to', $user?->id ?? 0);
    }

    public function project() { return $this->belongsTo(Project::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function activities() { return $this->hasMany(LeadActivity::class)->latest(); }
    public function tasks() { return $this->hasMany(LeadTask::class); }
    public function customer() { return $this->hasOne(Customer::class); }
}
