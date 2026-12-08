<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Models\Project;
use App\Support\Crm;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(160),
                TextInput::make('phone')->tel()->maxLength(50),
                TextInput::make('email')->label('Email address')->email()->maxLength(160),
                Select::make('type')->options(Crm::TYPES)->required()->default('contact')->live(),
                Textarea::make('message')->rows(4)->columnSpanFull(),
            ]),
            Section::make('Pipeline')->columns(3)->schema([
                Select::make('status')->options(Crm::STATUSES)->required()->default('new')->native(false)->selectablePlaceholder(false),
                Select::make('assigned_to')->label('Assigned to')
                    ->options(fn () => Crm::agents())->searchable()->placeholder('Nobody yet')
                    ->disabled(fn () => ! Crm::seesAll(auth()->user()))->dehydrated(fn () => Crm::seesAll(auth()->user()))
                    ->default(fn () => ! Crm::seesAll(auth()->user()) ? auth()->id() : null),
                Select::make('project_id')->label('Project')->options(fn () => Project::query()->orderBy('name')->pluck('name', 'id')->all())->searchable()->placeholder('None'),
                TextInput::make('budget')->maxLength(120),
                TextInput::make('preferred_unit_size')->maxLength(120),
                TextInput::make('source')->default('website')->maxLength(30),
            ]),
            Section::make('Land')->columns(2)->visible(fn (Get $get) => $get('type') === 'landowner')->schema([
                TextInput::make('land_address')->maxLength(255),
                TextInput::make('land_size')->label('Land size (katha)')->maxLength(60),
            ]),
            Section::make('Where it came from')->collapsed()->columns(2)->schema([
                TextInput::make('page_url')->label('Page')->disabled()->dehydrated(false),
                TextInput::make('ip')->label('IP address')->disabled()->dehydrated(false),
                Textarea::make('utm')->label('Campaign (UTM)')->rows(2)->disabled()->dehydrated(false)
                    ->formatStateUsing(fn ($state) => is_array($state) ? collect($state)->map(fn ($v, $k) => "$k: $v")->implode("\n") : $state)->columnSpanFull(),
            ]),
        ]);
    }
}
