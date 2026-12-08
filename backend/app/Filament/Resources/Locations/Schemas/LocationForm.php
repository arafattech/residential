<?php

namespace App\Filament\Resources\Locations\Schemas;

use App\Filament\Support\Slug;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class LocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Slug::from(TextInput::make('name')->required()->maxLength(80)),
            Slug::field(80, 'Used in the address /projects/location/your-slug.'),
            TextInput::make('sort_order')->numeric()->default(0),
        ]);
    }
}
