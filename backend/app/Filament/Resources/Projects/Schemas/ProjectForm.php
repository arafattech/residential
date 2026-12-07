<?php

namespace App\Filament\Resources\Projects\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('wagtail_id')
                    ->numeric(),
                TextInput::make('slug')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('layout')
                    ->required()
                    ->default('residential'),
                TextInput::make('project_type')
                    ->required()
                    ->default('residential'),
                TextInput::make('status_id')
                    ->numeric(),
                TextInput::make('location_id')
                    ->numeric(),
                TextInput::make('address'),
                TextInput::make('lat')
                    ->numeric(),
                TextInput::make('lng')
                    ->numeric(),
                TextInput::make('land_orientation'),
                TextInput::make('land_area'),
                TextInput::make('orientation'),
                TextInput::make('front_road'),
                TextInput::make('number_of_stories'),
                TextInput::make('number_of_basements')
                    ->numeric(),
                TextInput::make('number_of_car_parking')
                    ->numeric(),
                TextInput::make('floor_area'),
                TextInput::make('architect'),
                TextInput::make('structural_consultant'),
                TextInput::make('mep_consultant'),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('thumbnail'),
                FileUpload::make('og_image')
                    ->image(),
                TextInput::make('microsite_link'),
                Toggle::make('sold_out')
                    ->required(),
                Toggle::make('is_featured')
                    ->required(),
                Toggle::make('is_published')
                    ->required(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('sections'),
                TextInput::make('seo_title'),
                Textarea::make('seo_description')
                    ->columnSpanFull(),
                DateTimePicker::make('published_at'),
            ]);
    }
}
