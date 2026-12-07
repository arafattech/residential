<?php

namespace App\Filament\Widgets;

use App\Models\Lead;
use App\Support\Crm;
use Filament\Widgets\ChartWidget;

class LeadsBySourceChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'By type';

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        return Crm::sees(auth()->user());
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = Lead::query()->visibleTo(auth()->user())->selectRaw('type, count(*) n')->groupBy('type')->pluck('n', 'type');

        return [
            'datasets' => [['data' => $counts->values()->map(fn ($n) => (int) $n)->all(), 'backgroundColor' => ['#8e8a1f', '#827466', '#3c3c3b', '#c9b458', '#b8b3a7']]],
            'labels' => $counts->keys()->map(fn ($k) => Crm::TYPES[$k] ?? $k)->all(),
        ];
    }
}
