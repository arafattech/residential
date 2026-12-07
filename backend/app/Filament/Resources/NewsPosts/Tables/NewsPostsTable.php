<?php

namespace App\Filament\Resources\NewsPosts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class NewsPostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('header_image.path')->label('')->disk('public')->square()->size(48),
                TextColumn::make('title')->searchable()->limit(70),
                TextColumn::make('kind')->label('Type')->badge()->sortable(),
                TextColumn::make('published_at')->label('Date')->date('d M Y')->sortable(),
                IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->filters([
                SelectFilter::make('kind')->label('Type')->options(['news' => 'News', 'event' => 'Event', 'blog' => 'Blog']),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->paginated([20, 50, 100]);
    }
}
