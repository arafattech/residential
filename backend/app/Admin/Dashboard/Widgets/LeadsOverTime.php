<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\Widget;
use App\Admin\Support\DashboardRange;
use App\Models\Lead;
use App\Models\User;
use App\Support\Crm;

class LeadsOverTime extends Widget
{
    protected int $sort = 3;

    public function visibleTo(?User $user): bool
    {
        return Crm::sees($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $leads = fn () => Lead::query()->visibleTo($user);

        // both lines share one set of days / weeks / months, so they line up on the same axis
        $window = $range->window($leads(), 'created_at');
        $new = $range->series($leads(), 'created_at', $window);
        $won = $range->series($leads()->where('status', 'won'), 'updated_at', $window);

        return [
            'title' => 'Leads over time',
            'unit' => $window[1],
            'labels' => $new['labels'],
            'series' => [
                ['key' => 'new', 'label' => 'New leads', 'data' => $new['data'], 'slot' => 1, 'area' => true],
                ['key' => 'won', 'label' => 'Won', 'data' => $won['data'], 'slot' => 2, 'area' => false],
            ],
        ];
    }
}
