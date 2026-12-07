<?php

namespace App\Filament\Resources\JobDepartments\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class JobDepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(120)->live(onBlur: true)
                ->afterStateUpdated(fn ($state, $set, $get) => $get('slug') ? null : $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(120),
            TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers come first in the filter.'),
        ]);
    }
}
