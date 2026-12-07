<?php

namespace App\Filament\Resources\Icons\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class IconForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('label')->required()->maxLength(120)->helperText('Shown when picking an amenity.'),
            TextInput::make('key')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(120)
                ->helperText('Internal name, for example custom-pool. Projects refer to the icon by this name, so do not change it for icons already in use.'),
            Textarea::make('svg')->label('SVG code')->rows(10)->columnSpanFull()
                ->helperText('Paste the full <svg ...>...</svg>. Single-colour line icons look best.'),
        ]);
    }
}
