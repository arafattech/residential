<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Filament\Widgets\ChartWidget;

/** Projects on the website by status (not tied to the date range: it is how things stand now). */
class ProjectsByStatusChart extends ChartWidget
{
    protected static ?int $sort = 11;

    protected ?string $heading = 'Projects on the website (now)';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin']);
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $rows = Project::published()->join('project_statuses', 'project_statuses.id', '=', 'projects.status_id')
            ->selectRaw('project_statuses.name as name, count(*) n')->groupBy('project_statuses.name')->orderByDesc('n')->get();

        return [
            'datasets' => [['data' => $rows->pluck('n')->map(fn ($n) => (int) $n)->all(), 'backgroundColor' => ['#8e8a1f', '#827466', '#3c3c3b', '#c9b458', '#b8b3a7']]],
            'labels' => $rows->pluck('name')->all(),
        ];
    }
}
