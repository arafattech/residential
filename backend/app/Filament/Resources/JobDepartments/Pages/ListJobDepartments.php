<?php

namespace App\Filament\Resources\JobDepartments\Pages;

use App\Filament\Resources\JobDepartments\JobDepartmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJobDepartments extends ListRecords
{
    protected static string $resource = JobDepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
