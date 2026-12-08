<?php

namespace App\Filament\Resources\JobListings\Schemas;

use App\Filament\Support\Slug;
use App\Models\JobListing;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;

class JobListingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Job')->columns(2)->schema([
                Slug::from(TextInput::make('position')->label('Job title')->required()->maxLength(190)->columnSpanFull()),
                Slug::field(190, 'Web address: /career/your-slug.'),
                Select::make('department_id')->label('Department')->relationship('department', 'name')->required()->preload()->searchable(),
                Select::make('job_type_id')->label('Job type')->relationship('type', 'name')->preload()->createOptionForm([TextInput::make('name')->required()]),
                Select::make('level')->options(['Entry-Level' => 'Entry-Level', 'Mid-Level' => 'Mid-Level', 'Senior-Level' => 'Senior-Level', 'Executive' => 'Executive'])->native(false),
                TextInput::make('location')->default('Dhaka')->maxLength(120),
                DatePicker::make('deadline')->label('Application deadline')->helperText('The job disappears from the website after this day, even when Open is on. Leave empty for no deadline.')->live(),
                Toggle::make('is_open')->label('Open (visible on the website)')->default(true)->inline(false)->live(),
                Placeholder::make('website_state')->label('On the website now')->columnSpanFull()
                    ->content(function (Get $get) {
                        $j = new JobListing(['is_open' => (bool) $get('is_open'), 'deadline' => $get('deadline') ?: null]);
                        [$label, , $why] = $j->websiteState();

                        return $label.': '.$why;
                    }),
            ]),
            Section::make('Description')->schema([
                RichEditor::make('description')->toolbarButtons(['bold', 'italic', 'h3', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])->columnSpanFull(),
            ]),
        ]);
    }
}
