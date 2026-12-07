<?php

namespace App\Filament\Widgets;

use App\Models\Lead;
use App\Models\LeadTask;
use App\Support\Crm;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LeadStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Leads';

    public static function canView(): bool
    {
        return Crm::sees(auth()->user());
    }

    protected function getStats(): array
    {
        $u = auth()->user();
        $leads = fn () => Lead::query()->visibleTo($u);
        $tasks = LeadTask::query()->whereNull('done_at')->whereNotNull('due_at')->where('due_at', '<=', now()->endOfDay())
            ->when(! Crm::seesAll($u), fn ($q) => $q->where('user_id', $u->id));

        return [
            Stat::make('New today', $leads()->where('created_at', '>=', now()->startOfDay())->count()),
            Stat::make('New this week', $leads()->where('created_at', '>=', now()->startOfWeek())->count()),
            Stat::make('Open leads', $leads()->whereNotIn('status', ['won', 'lost'])->count())->description('Not won or lost yet'),
            Stat::make('Won this month', $leads()->where('status', 'won')->where('updated_at', '>=', now()->startOfMonth())->count())->color('success'),
            Stat::make('Follow-ups due', $tasks->count())->description('Due today or overdue')->color($tasks->count() ? 'danger' : 'gray'),
        ];
    }
}
