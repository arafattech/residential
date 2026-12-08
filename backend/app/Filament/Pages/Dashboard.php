<?php

namespace App\Filament\Pages;

use App\Filament\Support\DashboardRange;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Actions\FilterAction;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/** Dashboard with a date range at the top right. Every widget on it follows the chosen period. */
class Dashboard extends BaseDashboard
{
    use HasFiltersAction;

    protected function getHeaderActions(): array
    {
        return [
            FilterAction::make()
                ->label(fn (): string => DashboardRange::resolve($this->filters)['label'])
                ->icon(Heroicon::OutlinedCalendarDays)
                ->modalHeading('Date range')
                ->modalDescription('All numbers, charts and lists on this page follow the period you choose.')
                ->fillForm(fn (): array => $this->filters ?? ['range' => 'last_30'])
                ->schema([
                    Select::make('range')->label('Period')->options(DashboardRange::PRESETS)->default('last_30')->selectablePlaceholder(false)->live(),
                    DatePicker::make('from')->label('From')->native(false)->maxDate(now())->visible(fn (Get $get): bool => $get('range') === 'custom')->required(fn (Get $get): bool => $get('range') === 'custom'),
                    DatePicker::make('to')->label('To')->native(false)->maxDate(now())->visible(fn (Get $get): bool => $get('range') === 'custom')->required(fn (Get $get): bool => $get('range') === 'custom'),
                ]),
        ];
    }
}
