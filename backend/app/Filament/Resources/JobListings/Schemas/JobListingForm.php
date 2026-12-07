<?php

namespace App\Filament\Resources\JobListings\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Filament\Schemas\Components\Section;

class JobListingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Job')->columns(2)->schema([
                TextInput::make('position')->label('Job title')->required()->maxLength(190)->columnSpanFull()->live(onBlur: true)
                    ->afterStateUpdated(function ($state, $set, $get, string $operation) {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(190)->helperText('Web address: /career/your-slug'),
                Select::make('department_id')->label('Department')->relationship('department', 'name')->required()->preload()->searchable(),
                Select::make('job_type_id')->label('Job type')->relationship('type', 'name')->preload()->createOptionForm([TextInput::make('name')->required()]),
                Select::make('level')->options(['Entry-Level' => 'Entry-Level', 'Mid-Level' => 'Mid-Level', 'Senior-Level' => 'Senior-Level', 'Executive' => 'Executive'])->native(false),
                TextInput::make('location')->default('Dhaka')->maxLength(120),
                DatePicker::make('deadline')->label('Application deadline')->helperText('The job disappears from the website after this day.'),
                Toggle::make('is_open')->label('Open (visible on the website)')->default(true)->inline(false),
            ]),
            Section::make('Description')->schema([
                RichEditor::make('description')->toolbarButtons(['bold', 'italic', 'h3', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])->columnSpanFull(),
            ]),
        ]);
    }
}
