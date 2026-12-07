<?php

namespace App\Filament\Resources\MenuItems;

use App\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use App\Models\MenuItem;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?string $navigationLabel = 'Menu';

    protected static ?string $modelLabel = 'menu item';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('menu')->default('main'),
                Select::make('parent_id')
                    ->label('Parent item')
                    ->helperText('Leave empty for a top-level item. Parent items usually have no link and just open their sub-menu.')
                    ->relationship('parent', 'label', fn ($query) => $query->whereNull('parent_id'))
                    ->searchable()
                    ->preload(),
                TextInput::make('label')->required()->maxLength(100),
                TextInput::make('url')
                    ->label('Link')
                    ->helperText('Site path like /projects, or a full https:// address. Empty = no link.')
                    ->maxLength(500),
                Toggle::make('open_in_new_tab')->label('Open in new tab'),
                Toggle::make('is_active')->label('Show in menu')->default(true),
                Hidden::make('sort_order')->default(fn () => (int) MenuItem::max('sort_order') + 1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('parent'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('label')
                    ->formatStateUsing(fn ($state, MenuItem $record) => ($record->parent_id ? '— ' : '').$state)
                    ->weight(fn (MenuItem $record) => $record->parent_id ? null : 'bold')
                    ->searchable(),
                TextColumn::make('parent.label')->label('Parent'),
                TextColumn::make('url')->label('Link'),
                ToggleColumn::make('is_active')->label('Shown'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin', 'Content Editor']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMenuItems::route('/'),
        ];
    }
}
