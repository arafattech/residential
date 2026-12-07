<?php

namespace App\Filament\Resources\JobListings\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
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
                TextColumn::make('deadline')->date('d M Y')->sortable(),
                TextColumn::make('applications_count')->counts('applications')->label('Applications')->badge(),
                IconColumn::make('is_open')->label('Open')->boolean(),
            ])
            ->filters([
                SelectFilter::make('department')->relationship('department', 'name'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->paginated([20, 50, 100]);
    }
}
