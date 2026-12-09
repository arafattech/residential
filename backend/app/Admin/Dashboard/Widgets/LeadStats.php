<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\Stat;
use App\Admin\Dashboard\Widget;
use App\Admin\Support\DashboardRange;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Models\User;
use App\Support\Crm;

/** The six lead numbers at the top (what the sales team and the managers watch). */
class LeadStats extends Widget
{
    protected int $sort = 1;

    public function visibleTo(?User $user): bool
    {
        return Crm::sees($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $leads = fn () => Lead::query()->visibleTo($user);

        // won / lost are counted by the day the lead was last changed (the day it was closed)
        $conditions = [
            'new' => ['created_at between ? and ?', $range->bounds()],
            'won' => ["status = 'won' and updated_at between ? and ?", $range->bounds()],
            'lost' => ["status = 'lost' and updated_at between ? and ?", $range->bounds()],
            'open' => ["status not in ('won', 'lost')", []],
        ];
        if ($before = $range->previousBounds()) {
            $conditions += [
                'new_before' => ['created_at between ? and ?', $before],
                'won_before' => ["status = 'won' and updated_at between ? and ?", $before],
                'lost_before' => ["status = 'lost' and updated_at between ? and ?", $before],
            ];
        }
        $c = $this->counts($leads(), $conditions);
        [$new, $won, $lost] = [$c['new'], $c['won'], $c['lost']];

        $due = LeadTask::query()->whereNull('done_at')->whereNotNull('due_at')->where('due_at', '<=', now()->endOfDay())
            ->when(! Crm::seesAll($user), fn ($q) => $q->where('user_id', $user?->id))->count();

        $winRate = ($won + $lost) > 0 ? round($won / ($won + $lost) * 100) : 0;

        return [
            'title' => 'Leads · '.$range->label,
            'stats' => [
                Stat::make('New leads', $new)->trend(DashboardRange::trend($new, $c['new_before'] ?? null))
                    ->chart($range->series($leads(), 'created_at')['data']),
                Stat::make('Won', $won)->trend(DashboardRange::trend($won, $c['won_before'] ?? null)),
                Stat::make('Lost', $lost)->trend(DashboardRange::trend($lost, $c['lost_before'] ?? null, upIsGood: false)),
                Stat::make('Win rate', $winRate.'%')->description($won.' won of '.($won + $lost).' closed')->color($winRate >= 50 ? 'success' : 'gray'),
                Stat::make('Open leads', $c['open'])->description('Not won or lost yet (right now)'),
                Stat::make('Follow-ups due', $due)->description('Due today or overdue (right now)')->color($due ? 'danger' : 'gray'),
            ],
        ];
    }
}
