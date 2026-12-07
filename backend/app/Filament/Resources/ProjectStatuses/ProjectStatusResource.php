<?php

namespace App\Filament\Resources\ProjectStatuses;

use App\Filament\Resources\ProjectStatuses\Pages\CreateProjectStatus;
use App\Filament\Resources\ProjectStatuses\Pages\EditProjectStatus;
use App\Filament\Resources\ProjectStatuses\Pages\ListProjectStatuses;
use App\Filament\Resources\ProjectStatuses\Schemas\ProjectStatusForm;
use App\Filament\Resources\ProjectStatuses\Tables\ProjectStatusesTable;
use App\Models\ProjectStatus;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ProjectStatusResource extends Resource
{
    protected static ?string $model = ProjectStatus::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ProjectStatusForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProjectStatusesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjectStatuses::route('/'),
            'create' => CreateProjectStatus::route('/create'),
            'edit' => EditProjectStatus::route('/{record}/edit'),
        ];
    }

    // Phase 1 read-only: real edit forms arrive in later phases.
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
