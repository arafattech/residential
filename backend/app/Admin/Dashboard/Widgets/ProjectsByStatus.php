<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\Charts\Donut;
use App\Admin\Dashboard\Widget;
use App\Admin\Support\DashboardRange;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\User;

/** Projects on the website by status. Not tied to the period: it is how things stand now. */
class ProjectsByStatus extends Widget
{
    protected int $sort = 11;

    protected string $span = 'third';

    public function visibleTo(?User $user): bool
    {
        return $this->seesOverview($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $found = Project::published()->join('project_statuses', 'project_statuses.id', '=', 'projects.status_id')
            ->selectRaw('project_statuses.name as name, count(*) n')->groupBy('project_statuses.name')->orderByDesc('n')->orderBy('project_statuses.name')->get();

        // a status keeps its colour whatever the other statuses are (their order in the Project statuses list)
        $slots = array_flip(ProjectStatus::query()->orderBy('sort_order')->orderBy('id')->pluck('name')->all());
        $rows = $found->map(fn ($r) => [
            'key' => $r->name, 'label' => $r->name, 'value' => (int) $r->n,
            'slot' => isset($slots[$r->name]) && $slots[$r->name] < Donut::SLOTS ? $slots[$r->name] + 1 : 'other',
        ])->all();
        $rows = Donut::fold($rows);

        return ['title' => 'Projects on the website (now)', 'rows' => $rows, 'total' => array_sum(array_column($rows, 'value')), 'unit' => 'projects'];
    }
}
