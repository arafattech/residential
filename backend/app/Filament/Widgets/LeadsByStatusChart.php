<?php

namespace App\Filament\Widgets;

use App\Models\Lead;
use App\Support\Crm;
use Filament\Widgets\ChartWidget;

class LeadsByStatusChart extends ChartWidget
{
    protected static ?int $sort = 2;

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
        $counts = Lead::query()->visibleTo(auth()->user())->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');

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
