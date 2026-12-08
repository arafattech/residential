<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardRange;
use App\Models\Lead;
use App\Support\Crm;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class LeadsByStatusChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected ?string $heading = 'Pipeline (by status)';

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
        $counts = Lead::query()->visibleTo(auth()->user())->whereBetween('leads.created_at', [$r['from'], $r['to']])->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

        return [
            'datasets' => [['label' => 'Leads', 'data' => collect(Crm::STATUSES)->keys()->map(fn ($k) => (int) ($counts[$k] ?? 0))->all(), 'backgroundColor' => '#8e8a1f']],
            'labels' => array_values(Crm::STATUSES),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
