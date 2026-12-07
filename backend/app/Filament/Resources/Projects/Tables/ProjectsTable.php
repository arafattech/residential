<?php

namespace App\Filament\Resources\Projects\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('status.name')->label('Status')->badge()->sortable(),
                TextColumn::make('location.name')->label('Location')->sortable(),
                TextColumn::make('address')->searchable()->limit(40),
                TextColumn::make('project_type')->label('Type')->badge(),
                TextColumn::make('layout')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('land_area')->toggleable(),
                TextColumn::make('number_of_stories')->label('Floors')->toggleable(),
                TextColumn::make('architect')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_published')->label('Published')->boolean(),
                TextColumn::make('slug')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sort_order')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('published_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->relationship('status', 'name'),
                SelectFilter::make('location')->relationship('location', 'name'),
                SelectFilter::make('project_type')->options(['residential' => 'Residential', 'commercial' => 'Commercial']),
            ])
            ->reorderable('sort_order')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->paginated([20, 50, 100]);
    }
}
