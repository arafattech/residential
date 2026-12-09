<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\Widget;
use App\Admin\Support\DashboardRange;
use App\Models\Lead;
use App\Models\User;
use App\Support\Crm;

class LeadsByProject extends Widget
{
    protected int $sort = 6;

    protected string $span = 'third';

    public function visibleTo(?User $user): bool
    {
        return Crm::sees($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $rows = Lead::query()->visibleTo($user)->whereBetween('leads.created_at', $range->bounds())->whereNotNull('project_id')
            ->join('projects', 'projects.id', '=', 'leads.project_id')
            ->selectRaw('projects.name as name, count(*) n')->groupBy('projects.name')->orderByDesc('n')->orderBy('projects.name')->limit(8)->get()
            ->map(fn ($r) => ['key' => $r->name, 'label' => $r->name, 'value' => (int) $r->n])->all();

        return ['title' => 'Top projects by leads', 'rows' => $rows, 'total' => array_sum(array_column($rows, 'value')), 'unit' => 'leads'];
    }
}
