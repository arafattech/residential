<?php

namespace App\Filament\Resources\TeamMembers\Schemas;

use App\Filament\Support\ImageFields;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TeamMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Person')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(160)->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, $set, $get) => $get('slug') ? null : $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(160),
                TextInput::make('designation')->label('Title')->maxLength(160)->helperText('For example DIRECTOR, shown in olive under the name.'),
                Select::make('group')->required()->default('board')
                    ->options(['board' => 'Board of Directors', 'senior' => 'Senior Management Team'])
                    ->helperText('Which row of the Our Team page the person appears in.'),
                Toggle::make('is_featured')->label('Featured (large row at the top of the group)')->helperText('One person per group. Shows an inline paragraph with SHOW MORE.'),
                Toggle::make('is_published')->label('Published')->default(true),
                TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers come first.'),
            ]),
            Section::make('Photo and biography')->schema([
                ImageFields::single('image', 'Photo (portrait, about 4:5)', 'team'),
                RichEditor::make('bio')->label('Biography')->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])->columnSpanFull(),
            ]),
        ]);
    }
}
