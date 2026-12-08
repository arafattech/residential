<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardRange;
use App\Models\Lead;
use App\Support\Crm;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class LeadsByProjectChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 6;

    protected ?string $heading = 'Top projects by leads';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return Crm::sees(auth()->user());
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $r = DashboardRange::resolve($this->pageFilters);
        $rows = Lead::query()->visibleTo(auth()->user())->whereBetween('leads.created_at', [$r['from'], $r['to']])->whereNotNull('project_id')->join('projects', 'projects.id', '=', 'leads.project_id')
            ->selectRaw('projects.name as name, count(*) n')->groupBy('projects.name')->orderByDesc('n')->limit(8)->get();

        return [
            'datasets' => [['label' => 'Leads', 'data' => $rows->pluck('n')->map(fn ($n) => (int) $n)->all(), 'backgroundColor' => '#827466']],
            'labels' => $rows->pluck('name')->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
