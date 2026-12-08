<?php

namespace App\Filament\Resources\ProjectStatuses\Schemas;

use App\Filament\Support\Slug;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProjectStatusForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Slug::from(TextInput::make('name')->required()->maxLength(60)),
            Slug::field(60, 'Used in web addresses such as /projects/ongoing.'),
            TextInput::make('sort_order')->numeric()->default(0),
        ]);
    }
}
