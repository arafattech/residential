<?php

namespace App\Filament\Resources\Leads\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('type')
                    ->required()
                    ->default('contact'),
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                TextInput::make('phone')
                    ->tel(),
                Textarea::make('message')
                    ->columnSpanFull(),
                TextInput::make('project_id')
                    ->numeric(),
                TextInput::make('land_address'),
                TextInput::make('land_size'),
                TextInput::make('source')
                    ->required()
                    ->default('website'),
                TextInput::make('status')
                    ->required()
                    ->default('new'),
                TextInput::make('assigned_to')
                    ->numeric(),
                TextInput::make('budget'),
                TextInput::make('preferred_unit_size'),
                TextInput::make('utm'),
                TextInput::make('page_url')
                    ->url(),
                TextInput::make('ip'),
            ]);
    }
}
