<?php

namespace App\Filament\Resources\Icons\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class IconForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')
                    ->required(),
                TextInput::make('label'),
                Textarea::make('svg')
                    ->columnSpanFull(),
            ]);
    }
}
