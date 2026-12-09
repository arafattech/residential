<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\Charts\Donut;
use App\Admin\Dashboard\Widget;
use App\Admin\Support\DashboardRange;
use App\Models\Lead;
use App\Models\User;
use App\Support\Crm;

/** Leads by type (contact, client, landowner ...). */
class LeadsBySource extends Widget
{
    protected int $sort = 5;

    protected string $span = 'third';

    public function visibleTo(?User $user): bool
    {
        return Crm::sees($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $counts = Lead::query()->visibleTo($user)->whereBetween('leads.created_at', $range->bounds())
            ->selectRaw('type, count(*) n')->groupBy('type')->orderByDesc('n')->orderBy('type')->pluck('n', 'type');

        // a type keeps its colour whatever the other types are (the order of Crm::TYPES)
        $slots = array_flip(array_keys(Crm::TYPES));
        $rows = $counts->map(fn ($n, $type) => [
            'key' => (string) $type, 'label' => Crm::TYPES[$type] ?? (string) $type, 'value' => (int) $n,
            'slot' => isset($slots[$type]) ? $slots[$type] + 1 : 'other',
        ])->values()->all();
        $rows = Donut::fold($rows);

        return ['title' => 'By type', 'rows' => $rows, 'total' => array_sum(array_column($rows, 'value')), 'unit' => 'leads'];
    }
}
