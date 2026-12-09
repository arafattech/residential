<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\TableWidget;
use App\Admin\Support\DashboardRange;
use App\Models\Lead;
use App\Models\User;
use App\Support\Crm;

class RecentLeads extends TableWidget
{
    protected int $sort = 8;

    public function visibleTo(?User $user): bool
    {
        return Crm::sees($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $term = $this->searchTerm();
        $leads = $this->paginate(
            Lead::query()->select(['id', 'type', 'name', 'status', 'project_id', 'assigned_to', 'created_at'])
                ->with(['project:id,name', 'assignee:id,name'])->visibleTo($user)
                ->whereBetween('created_at', $range->bounds())
                ->when($term !== '', fn ($q) => $this->whereContains($q, 'name', $term))
                ->latest()->orderByDesc('id')
        )->through(fn (Lead $l) => [
            'received' => $l->created_at,
            'name' => $l->name,
            'type' => Crm::TYPES[$l->type] ?? $l->type,
            'project' => $l->project?->name,
            'status' => Crm::STATUSES[$l->status] ?? $l->status,
            'status_color' => Crm::STATUS_COLORS[$l->status] ?? 'gray',
            'owner' => $l->assignee?->name,
            'url' => $this->editUrl('leads', $l->id),
        ]);

        return [
            'title' => 'Latest leads in this period',
            'rows' => $leads,
            'search' => $term,
            'showOwner' => Crm::seesAll($user),
            'widget' => $this,
        ];
    }
}
