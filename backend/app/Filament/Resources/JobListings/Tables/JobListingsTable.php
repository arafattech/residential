<?php

namespace App\Filament\Resources\JobListings\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use App\Models\JobListing;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class JobListingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('position')->label('Job')->searchable()->limit(60),
                TextColumn::make('department.name')->label('Department')->sortable(),
                TextColumn::make('type.name')->label('Type')->badge(),
                TextColumn::make('deadline')->date('d M Y')->sortable()->color(fn (JobListing $r) => $r->websiteState()[0] === 'Deadline passed' ? 'danger' : null),
                TextColumn::make('applications_count')->counts('applications')->label('Applications')->badge(),
                ToggleColumn::make('is_open')->label('Open')
                    ->afterStateUpdated(function (JobListing $record, $state) {
                        // switching on is not enough when the deadline has passed: say so instead of leaving the owner guessing
                        [$label, , $why] = $record->websiteState();
                        if ($state && $label !== 'Visible') {
                            Notification::make()->title('Switched on, but still not on the website')->body($why)->warning()->persistent()->send();
                        }
                    }),
                TextColumn::make('on_website')->label('On website')->badge()
                    ->state(fn (JobListing $r) => $r->websiteState()[0])
                    ->color(fn (JobListing $r) => $r->websiteState()[1])
                    ->tooltip(fn (JobListing $r) => $r->websiteState()[2]),
            ])
            ->filters([
                SelectFilter::make('department')->relationship('department', 'name'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->paginated([20, 50, 100]);
    }
}
