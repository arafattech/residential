<?php

namespace App\Admin\Dashboard\Widgets;

use App\Admin\Dashboard\Widget;
use App\Admin\Support\DashboardRange;
use App\Models\User;
use App\Support\Crm;

/** Who got how many leads and how many they closed (managers and admins). */
class TeamPerformance extends Widget
{
    protected int $sort = 7;

    public function visibleTo(?User $user): bool
    {
        return Crm::seesAll($user);
    }

    public function data(DashboardRange $range, ?User $user): array
    {
        $bounds = $range->bounds();
        // (not the ->role() scope: it throws when a role was never created, and this page must always open)
        $people = User::query()->whereHas('roles', fn ($q) => $q->where('guard_name', 'web')->whereIn('name', ['Sales Agent', 'Sales Manager']))
            ->withCount([
                'leads as got' => fn ($q) => $q->whereBetween('created_at', $bounds),
                'leads as won' => fn ($q) => $q->where('status', 'won')->whereBetween('updated_at', $bounds),
                'leads as lost' => fn ($q) => $q->where('status', 'lost')->whereBetween('updated_at', $bounds),
                'leads as open' => fn ($q) => $q->whereNotIn('status', ['won', 'lost']),
            ])->orderByDesc('got')->orderBy('name')->get();

        return [
            'title' => 'Sales team in this period',
            'rows' => $people->map(fn (User $p) => [
                'name' => $p->name, 'got' => (int) $p->got, 'won' => (int) $p->won, 'lost' => (int) $p->lost, 'open' => (int) $p->open,
                'rate' => ($p->won + $p->lost) > 0 ? round($p->won / ($p->won + $p->lost) * 100).'%' : '—',
            ])->all(),
        ];
    }
}
