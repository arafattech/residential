<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardRange;
use App\Models\Lead;
use App\Support\Crm;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class LeadsOverTimeChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Leads over time';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    public static function canView(): bool
    {
        return Crm::sees(auth()->user());
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $u = auth()->user();
        $r = DashboardRange::resolve($this->pageFilters);
        $new = DashboardRange::series(Lead::query()->visibleTo($u), 'created_at', $r);
        $won = DashboardRange::series(Lead::query()->visibleTo($u)->where('status', 'won'), 'updated_at', $r);

        return [
            'datasets' => [
                ['label' => 'New leads', 'data' => $new['data'], 'borderColor' => '#8e8a1f', 'backgroundColor' => 'rgba(142,138,31,.15)', 'fill' => true, 'tension' => .3],
                ['label' => 'Won', 'data' => $won['data'], 'borderColor' => '#16a34a', 'backgroundColor' => 'rgba(22,163,74,.1)', 'tension' => .3],
            ],
            'labels' => $new['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => true, 'position' => 'bottom']], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
