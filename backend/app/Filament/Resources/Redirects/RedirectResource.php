<?php

namespace App\Filament\Resources\Redirects;

use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Models\Redirect;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static ?string $navigationLabel = 'Redirects';


    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('from_path')->label('Old address')->required()->maxLength(255)
                ->placeholder('/old-page')->unique(ignoreRecord: true)
                ->helperText('Path on this site that visitors and Google still use, for example /projects/old-name.')
                ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                    if (! str_starts_with(trim((string) $value), '/')) {
                        $fail('Start with a slash, for example /old-page.');
                    }
                })
                ->dehydrateStateUsing(fn (?string $state) => Redirect::normalize((string) $state)),
            TextInput::make('to_url')->label('New address')->required()->maxLength(500)
                ->placeholder('/projects/new-name')
                ->helperText('A path on this site (/projects/new-name) or a full link (https://...).')
                ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                    $v = trim((string) $value);
                    if (! (str_starts_with($v, '/') || preg_match('#^https?://#i', $v))) {
                        $fail('Use a path that starts with / or a full https:// link.');
                    }
                }),
            Select::make('status_code')->label('Type')->options([301 => '301 Permanent (recommended)', 302 => '302 Temporary'])->default(301)->required(),
            Toggle::make('is_active')->label('Active')->default(true),
            TextInput::make('note')->maxLength(255)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')->label('Old address')->searchable()->sortable(),
                TextColumn::make('to_url')->label('New address')->searchable()->limit(60),
                TextColumn::make('status_code')->label('Type')->badge(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('note')->toggleable(isToggledHiddenByDefault: true)->limit(40),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin', 'Content Editor']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }
}
