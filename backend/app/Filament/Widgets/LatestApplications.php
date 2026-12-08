<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Filament\Support\DashboardRange;
use App\Models\JobApplication;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class LatestApplications extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin']);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Job applications in this period')
            ->query(function () {
                $r = DashboardRange::resolve($this->pageFilters);

                return JobApplication::query()->whereBetween('created_at', [$r['from'], $r['to']])->latest();
            })
            ->columns([
                TextColumn::make('created_at')->label('Received')->dateTime('d M H:i'),
                TextColumn::make('name'),
                TextColumn::make('job_title')->label('Job'),
                TextColumn::make('email'),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([Action::make('open')->label('Open')->url(fn (JobApplication $r) => JobApplicationResource::getUrl('edit', ['record' => $r->id]))])
            ->emptyStateHeading('No applications in this period')
            ->paginated([5, 10])->defaultPaginationPageOption(5);
    }
}
