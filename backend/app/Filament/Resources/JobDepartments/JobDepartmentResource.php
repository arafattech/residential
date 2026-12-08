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

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?int $navigationSort = 52;

    protected static ?string $navigationLabel = 'Job departments';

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

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin', 'Content Editor']);
    }
}
