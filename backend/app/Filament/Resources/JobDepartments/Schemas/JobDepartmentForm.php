<?php

namespace App\Filament\Resources\JobDepartments\Schemas;

use App\Filament\Support\Slug;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class JobDepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Slug::from(TextInput::make('name')->required()->maxLength(120)),
            Slug::field(120),
            TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers come first in the filter.'),
        ]);
    }
}
