<?php

namespace App\Support;

use App\Admin\Access;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\AdminNotice;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Round-robin: of the people who get new leads by themselves (leads.auto), the one whose latest lead is the oldest gets the next one. */
class LeadAssigner
{
    public static function autoAssign(Lead $lead): void
    {
        if ($lead->assigned_to || ! in_array($lead->type, Crm::AUTO_ASSIGN_TYPES, true)) {
            return;
        }
        $agent = Access::holders('leads.auto')
            ->withMax('assignedLeads', 'id')
            ->orderByRaw('assigned_leads_max_id is not null')
            ->orderBy('assigned_leads_max_id')
            ->orderBy('id')
            ->first();
        if (! $agent) {
            return;
        }
        $lead->forceFill(['assigned_to' => $agent->id])->saveQuietly();
        self::notify($lead, $agent);
    }

    /** In-app (bell) and email notice to the person who got the lead. */
    public static function notify(Lead $lead, User $to): void
    {
        $what = (Crm::TYPES[$lead->type] ?? 'Lead').': '.$lead->name;
        $url = route('admin.leads.edit', ['record' => $lead->getKey()]);
        try {
            $to->notify(new AdminNotice('New lead assigned to you', $what, $url));
        } catch (Throwable $e) {
            report($e);
        }
        try {
            Mail::raw("A lead was assigned to you.\n\n{$what}\nPhone: {$lead->phone}\nEmail: {$lead->email}\n\nOpen: ".$url, fn ($m) => $m->to($to->email)->subject("[CRM] New lead: {$lead->name}"));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
