<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Models\Lead;
use App\Models\Project;
use App\Support\Crm;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        $manager = fn () => Crm::seesAll(auth()->user());

        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Received')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('name')->searchable()->weight('medium'),
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => Crm::TYPES[$state] ?? $state)->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Crm::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => Crm::STATUS_COLORS[$state] ?? 'gray')->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('email')->label('Email address')->searchable(),
                TextColumn::make('project.name')->label('Project')->toggleable(),
                TextColumn::make('assignee.name')->label('Assigned to')->placeholder('Nobody')->toggleable(),
                TextColumn::make('source')->toggleable(),
                TextColumn::make('land_address')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('land_size')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('budget')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('page_url')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')->options(Crm::TYPES)->multiple(),
                SelectFilter::make('status')->options(Crm::STATUSES)->multiple(),
                SelectFilter::make('project_id')->label('Project')->options(fn () => Project::query()->orderBy('name')->pluck('name', 'id')->all())->searchable(),
                SelectFilter::make('source')->options(fn () => Lead::query()->whereNotNull('source')->distinct()->orderBy('source')->pluck('source', 'source')->all()),
                SelectFilter::make('assigned_to')->label('Assigned to')->options(fn () => Crm::agents())->visible($manager),
                Filter::make('unassigned')->label('Not assigned')->query(fn (Builder $q) => $q->whereNull('assigned_to'))->toggle()->visible($manager),
                Filter::make('received')->schema([
                    DatePicker::make('from'), DatePicker::make('until'),
                ])->columns(2)->query(fn (Builder $q, array $data) => $q
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))),
            ])
            ->recordActions([EditAction::make()->label('Open')])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('assign')->label('Assign to...')->icon('heroicon-o-user-plus')->visible($manager)
                        ->schema([Select::make('assigned_to')->label('Assign to')->options(fn () => Crm::agents())->required()->searchable()])
                        ->action(function (Collection $records, array $data) {
                            foreach ($records as $lead) {
                                $lead->update(['assigned_to' => $data['assigned_to']]);
                            }
                            Notification::make()->title($records->count().' leads assigned')->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('status')->label('Change status...')->icon('heroicon-o-arrow-path')
                        ->schema([Select::make('status')->options(Crm::STATUSES)->required()])
                        ->action(function (Collection $records, array $data) {
                            foreach ($records as $lead) {
                                $lead->update(['status' => $data['status']]);
                            }
                            Notification::make()->title($records->count().' leads updated')->success()->send();
                        })->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()->visible(fn () => Crm::canDelete(auth()->user())),
                ]),
            ]);
    }
}
