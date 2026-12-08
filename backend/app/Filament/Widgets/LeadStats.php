<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardRange;
use App\Models\Lead;
use App\Models\LeadTask;
use App\Support\Crm;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LeadStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected int|array|null $columns = 3;

    public static function canView(): bool
    {
        return Crm::sees(auth()->user());
    }

    protected function getHeading(): ?string
    {
        return 'Leads · '.DashboardRange::resolve($this->pageFilters)['label'];
    }

    protected function getStats(): array
    {
        $u = auth()->user();
        $r = DashboardRange::resolve($this->pageFilters);
        $leads = fn () => Lead::query()->visibleTo($u);
        $between = fn ($q, string $col, $from, $to) => $q->whereBetween($col, [$from, $to]);

        $new = $between($leads(), 'created_at', $r['from'], $r['to'])->count();
        $newBefore = $r['prev_from'] ? $between($leads(), 'created_at', $r['prev_from'], $r['prev_to'])->count() : null;

        $won = $between($leads()->where('status', 'won'), 'updated_at', $r['from'], $r['to'])->count();
        $wonBefore = $r['prev_from'] ? $between($leads()->where('status', 'won'), 'updated_at', $r['prev_from'], $r['prev_to'])->count() : null;

        $lost = $between($leads()->where('status', 'lost'), 'updated_at', $r['from'], $r['to'])->count();
        $lostBefore = $r['prev_from'] ? $between($leads()->where('status', 'lost'), 'updated_at', $r['prev_from'], $r['prev_to'])->count() : null;

        $winRate = ($won + $lost) > 0 ? round($won / ($won + $lost) * 100) : 0;
        $open = $leads()->whereNotIn('status', ['won', 'lost'])->count();
        $due = LeadTask::query()->whereNull('done_at')->whereNotNull('due_at')->where('due_at', '<=', now()->endOfDay())
            ->when(! Crm::seesAll($u), fn ($q) => $q->where('user_id', $u->id))->count();

        [$newText, $newIcon, $newColor] = DashboardRange::trend($new, $newBefore);
        [$wonText, $wonIcon, $wonColor] = DashboardRange::trend($won, $wonBefore);
        [$lostText, $lostIcon, $lostColor] = DashboardRange::trend($lost, $lostBefore, upIsGood: false);

        return [
            Stat::make('New leads', $new)->description($newText)->descriptionIcon($newIcon ?: null)->color($newColor)
                ->chart(DashboardRange::series($leads(), 'created_at', $r)['data']),
            Stat::make('Won', $won)->description($wonText)->descriptionIcon($wonIcon ?: null)->color($wonColor),
            Stat::make('Lost', $lost)->description($lostText)->descriptionIcon($lostIcon ?: null)->color($lostColor),
            Stat::make('Win rate', $winRate.'%')->description($won.' won of '.($won + $lost).' closed')->color($winRate >= 50 ? 'success' : 'gray'),
            Stat::make('Open leads', $open)->description('Not won or lost yet (right now)'),
            Stat::make('Follow-ups due', $due)->description('Due today or overdue (right now)')->color($due ? 'danger' : 'gray'),
        ];
    }
}
