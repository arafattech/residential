<?php

namespace App\Filament\Resources\JobDepartments;

use App\Filament\Resources\JobDepartments\Pages\CreateJobDepartment;
use App\Filament\Resources\JobDepartments\Pages\EditJobDepartment;
use App\Filament\Resources\JobDepartments\Pages\ListJobDepartments;
use App\Filament\Resources\JobDepartments\Schemas\JobDepartmentForm;
use App\Filament\Resources\JobDepartments\Tables\JobDepartmentsTable;
use App\Models\JobDepartment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class JobDepartmentResource extends Resource
{
    protected static ?string $model = JobDepartment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return JobDepartmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JobDepartmentsTable::configure($table);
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
            'index' => ListJobDepartments::route('/'),
            'create' => CreateJobDepartment::route('/create'),
            'edit' => EditJobDepartment::route('/{record}/edit'),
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
