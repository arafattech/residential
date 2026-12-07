<?php

namespace App\Filament\Resources\ProjectStatuses\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProjectStatusForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(60),
            TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(60)
                ->helperText('Used in web addresses such as /projects/ongoing.'),
            TextInput::make('sort_order')->numeric()->default(0),
        ]);
    }
}
