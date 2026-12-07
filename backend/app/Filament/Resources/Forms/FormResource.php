<?php

namespace App\Filament\Resources\Forms;

use App\Filament\Resources\Forms\Pages\CreateForm;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Filament\Resources\Forms\Pages\ListForms;
use App\Models\ContactForm;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class FormResource extends Resource
{
    protected static ?string $model = ContactForm::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 60;

    protected static ?string $navigationLabel = 'Forms';

    protected static ?string $modelLabel = 'form';

    protected static ?string $pluralModelLabel = 'forms';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Form')->columns(2)->schema([
                TextInput::make('name')->label('Name (only you see this)')->required()->maxLength(120),
                TextInput::make('key')->label('Short name')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(60)
                    ->helperText('Used inside the page. Do not change it for a form that is already on a page.'),
                Select::make('lead_type')->label('Type of lead it creates')->required()
                    ->options(['contact' => 'Contact', 'client' => 'Client', 'landowner' => 'Landowner']),
                Select::make('style')->label('Look')->required()
                    ->options(['underline' => 'Lines (Contact Us)', 'box' => 'Boxes in two columns (Landowners, Clients)']),
                TextInput::make('submit_label')->default('Submit')->maxLength(60),
                TextInput::make('notify_email')->label('Send an email to')->email()
                    ->helperText('Empty = the email address in Site Settings (Landowners use the land email).'),
                Textarea::make('success_message')->rows(2)->columnSpanFull()->helperText('Shown after a successful send.'),
                Toggle::make('is_active')->label('Active (visible and accepting messages)')->default(true),
            ]),
            Section::make('Fields')->schema([
                Repeater::make('fields')->label('Fields (drag to reorder)')->schema([
                    TextInput::make('label')->required()->maxLength(80)->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, $set, $get) => $get('key') ? null : $set('key', Str::snake(Str::ascii((string) $state)))),
                    TextInput::make('key')->label('Short name')->required()->alphaDash()->maxLength(40)->distinct()
                        ->helperText('Letters, numbers and _ only.'),
                    Select::make('type')->required()->default('text')
                        ->options(['text' => 'Short text', 'email' => 'Email', 'tel' => 'Phone number', 'textarea' => 'Long text']),
                    Select::make('maps_to')->label('Goes into the lead as')->default('')
                        ->options(['' => 'Added to the lead message'] + ContactForm::LEAD_FIELDS)
                        ->helperText('Name, email and phone fill the lead columns so the sales team can search them.'),
                    Toggle::make('required')->default(false)->inline(false),
                    Select::make('column')->label('Column (box look)')->default('left')->options(['left' => 'Left', 'right' => 'Right']),
                    TextInput::make('placeholder')->maxLength(120),
                    TextInput::make('hint')->label('Small hint under the label')->maxLength(120),
                ])->columns(2)->reorderable()->collapsible()->cloneable()
                    ->itemLabel(fn (array $state) => ($state['label'] ?? '').(($state['required'] ?? false) ? ' *' : ''))
                    ->addActionLabel('Add field')->minItems(1),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('key'),
                TextColumn::make('lead_type')->label('Lead type')->badge(),
                TextColumn::make('field_count')->label('Fields')->state(fn (ContactForm $r) => count($r->fields ?? [])),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListForms::route('/'),
            'create' => CreateForm::route('/create'),
            'edit' => EditForm::route('/{record}/edit'),
        ];
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin', 'Content Editor', 'Sales Manager']);
    }
}
