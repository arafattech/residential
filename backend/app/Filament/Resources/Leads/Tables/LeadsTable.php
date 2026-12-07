<?php

namespace App\Filament\Resources\Leads\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Received')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('type')->badge()->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('project_id')->toggleable(isToggledHiddenByDefault: true)
                    ->numeric()
                    ->sortable(),
                TextColumn::make('land_address')->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('land_size')->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('source')
                    ->searchable(),
                TextColumn::make('status')
                    ->searchable(),
                TextColumn::make('assigned_to')->toggleable(isToggledHiddenByDefault: true)
                    ->numeric()
                    ->sortable(),
                TextColumn::make('budget')->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('preferred_unit_size')->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('page_url')->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('ip')->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('type')->options([
                    'contact' => 'Contact', 'client' => 'Client', 'landowner' => 'Landowner',
                    'project_inquiry' => 'Project inquiry', 'career' => 'Career',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
