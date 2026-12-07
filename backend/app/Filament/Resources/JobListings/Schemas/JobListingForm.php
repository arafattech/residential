<?php

namespace App\Filament\Resources\JobListings\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class JobListingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('wagtail_id')
                    ->numeric(),
                TextInput::make('slug')
                    ->required(),
                TextInput::make('position')
                    ->required(),
                TextInput::make('location'),
                TextInput::make('department_id')
                    ->numeric(),
                TextInput::make('job_type_id')
                    ->numeric(),
                TextInput::make('level'),
                DatePicker::make('deadline'),
                Textarea::make('description')
                    ->columnSpanFull(),
                Toggle::make('is_open')
                    ->required(),
                DateTimePicker::make('published_at'),
            ]);
    }
}
