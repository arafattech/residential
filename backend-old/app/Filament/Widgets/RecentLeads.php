<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Support\DashboardRange;
use App\Models\Lead;
use App\Support\Crm;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class RecentLeads extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Crm::sees(auth()->user());
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest leads in this period')
            ->query(function () {
                $r = DashboardRange::resolve($this->pageFilters);

                return Lead::query()->with(['project', 'assignee'])->visibleTo(auth()->user())->whereBetween('created_at', [$r['from'], $r['to']])->latest();
            })
            ->columns([
                TextColumn::make('created_at')->label('Received')->dateTime('d M H:i'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => Crm::TYPES[$state] ?? $state),
                TextColumn::make('project.name')->label('Project')->placeholder('—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Crm::STATUSES[$state] ?? $state)->color(fn ($state) => Crm::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('assignee.name')->label('Owner')->placeholder('Not assigned')->visible(fn () => Crm::seesAll(auth()->user())),
            ])
            ->recordActions([Action::make('open')->label('Open')->url(fn (Lead $r) => LeadResource::getUrl('edit', ['record' => $r->id]))])
            ->emptyStateHeading('No leads in this period')
            ->paginated([5, 10])->defaultPaginationPageOption(5);
    }
}
