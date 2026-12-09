<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\TableWidget;
use App\Admin\Support\DashboardRange;
use App\Models\LeadTask;
use App\Models\User;
use App\Support\Crm;

/** Open follow-up tasks that are due within two days or already late. Not tied to the period: it is what to do now. */
class DueFollowUps extends TableWidget
{
    protected int $sort = 9;

    protected int $perPage = 10;

    public function visibleTo(?User $user): bool
    {
        return Crm::sees($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $all = Crm::seesAll($user);
        $tasks = $this->paginate(
            LeadTask::query()->select(['id', 'lead_id', 'user_id', 'title', 'due_at'])
                ->with(['lead:id,name', 'user:id,name'])
                ->whereNull('done_at')->whereNotNull('due_at')->where('due_at', '<=', now()->addDays(2))
                ->when(! $all, fn ($q) => $q->where('user_id', $user?->id))
                ->orderBy('due_at')->orderBy('id')
        )->through(fn (LeadTask $t) => [
            'due' => $t->due_at,
            'late' => $t->due_at->isPast(),
            'task' => $t->title,
            'lead' => $t->lead?->name,
            'owner' => $t->user?->name,
            'url' => $this->editUrl('leads', $t->lead_id),
        ]);

        return [
            'title' => $all ? 'Follow-ups due (all)' : 'My follow-ups due',
            'rows' => $tasks,
            'showOwner' => $all,
            'widget' => $this,
        ];
    }
}
