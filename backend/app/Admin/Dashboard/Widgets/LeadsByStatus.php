<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\Widget;
use App\Admin\Support\DashboardRange;
use App\Models\Lead;
use App\Models\User;
use App\Support\Crm;

class LeadsByStatus extends Widget
{
    protected int $sort = 4;

    protected string $span = 'third';

    public function visibleTo(?User $user): bool
    {
        return Crm::sees($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $counts = Lead::query()->visibleTo($user)->whereBetween('leads.created_at', $range->bounds())
            ->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

        // every status of the pipeline, in pipeline order, also the ones nobody is in
        $rows = collect(Crm::STATUSES)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'value' => (int) ($counts[$key] ?? 0)])->values()->all();

        return ['title' => 'Pipeline (by status)', 'rows' => $rows, 'total' => array_sum(array_column($rows, 'value')), 'unit' => 'leads'];
    }
}
