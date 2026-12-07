<?php

namespace App\Filament\Resources\Icons\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class IconsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('svg')->label('Icon')->html()->width('64px')
                    ->formatStateUsing(fn ($state) => $state ? '<div style="width:34px;height:34px;color:#111">'.preg_replace('/<svg\b/', '<svg style="width:100%;height:100%"', $state, 1).'</div>' : '—'),
                TextColumn::make('label')->searchable()->sortable(),
                TextColumn::make('key')->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->defaultSort('label')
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
