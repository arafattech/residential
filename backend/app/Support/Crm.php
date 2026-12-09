<?php

namespace App\Support;

use App\Admin\Access;
use App\Models\User;

/** Fixed lists and access rules for the CRM, in one place. */
class Crm
{
    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'site_visit' => 'Site visit',
        'negotiation' => 'Negotiation',
        'won' => 'Won',
        'lost' => 'Lost',
    ];

    public const STATUS_COLORS = [
        'new' => 'info', 'contacted' => 'gray', 'site_visit' => 'warning', 'negotiation' => 'primary', 'won' => 'success', 'lost' => 'danger',
    ];

    public const TYPES = [
        'contact' => 'Contact',
        'client' => 'Client',
        'landowner' => 'Landowner',
        'project_inquiry' => 'Project inquiry',
        'career' => 'Career',
    ];

    public const ACTIVITY_TYPES = ['note' => 'Note', 'call' => 'Call', 'email' => 'Email', 'visit' => 'Site visit', 'status_change' => 'Status change'];

    /** Lead types that are handed to the sales team automatically (career leads belong to HR). */
    public const AUTO_ASSIGN_TYPES = ['contact', 'client', 'landowner', 'project_inquiry'];

    /** May open the leads at all. */
    public static function sees(?User $u): bool
    {
        return Access::can($u, 'leads.view');
    }

    /** Sees every lead (and customer), and can hand leads out; without it only the leads given to them. */
    public static function seesAll(?User $u): bool
    {
        return Access::can($u, 'leads.view-all');
    }

    /** @return array<int,string> id => name of everyone who can be given leads */
    public static function agents(): array
    {
        return Access::holders('leads.receive')->orderBy('name')->pluck('name', 'id')->all();
    }
}
