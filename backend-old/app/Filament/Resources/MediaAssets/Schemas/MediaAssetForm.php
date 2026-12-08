<?php

namespace App\Filament\Resources\MediaAssets\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MediaAssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('wagtail_id')
                    ->numeric(),
                TextInput::make('title'),
                TextInput::make('alt'),
                TextInput::make('path'),
                TextInput::make('source_url')
                    ->url(),
                TextInput::make('width')
                    ->numeric(),
                TextInput::make('height')
                    ->numeric(),
                TextInput::make('bytes')
                    ->numeric(),
            ]);
    }
}
