<?php

namespace App\Support;

use App\Models\User;

/** Fixed lists and role rules for the CRM, in one place. */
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

    public const ROLES = ['Super Admin', 'Admin', 'Sales Manager', 'Sales Agent'];

    public static function sees(?User $u): bool
    {
        return (bool) $u?->hasAnyRole(self::ROLES);
    }

    /** Managers and admins see every lead; agents only their own. */
    public static function seesAll(?User $u): bool
    {
        return (bool) $u?->hasAnyRole(['Super Admin', 'Admin', 'Sales Manager']);
    }

    public static function canDelete(?User $u): bool
    {
        return (bool) $u?->hasAnyRole(['Super Admin', 'Admin']);
    }

    /** @return array<int,string> id => name of everyone who can own leads */
    public static function agents(): array
    {
        return User::role(['Sales Agent', 'Sales Manager'])->orderBy('name')->pluck('name', 'id')->all();
    }
}
