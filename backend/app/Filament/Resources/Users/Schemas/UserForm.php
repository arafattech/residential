<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText('On edit, leave empty to keep the current password.'),
                Select::make('roles')
                    ->relationship('roles', 'name', function (Builder $query) {
                        // Only a Super Admin can hand out the Super Admin role.
                        if (! auth()->user()?->hasRole('Super Admin')) {
                            $query->where('name', '!=', 'Super Admin');
                        }
                    })
                    ->multiple()
                    ->preload()
                    ->required(),
            ]);
    }
}
