<?php

namespace App\Filament\Resources\JobDepartments\Pages;

use App\Filament\Resources\JobDepartments\JobDepartmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditJobDepartment extends EditRecord
{
    protected static string $resource = JobDepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
