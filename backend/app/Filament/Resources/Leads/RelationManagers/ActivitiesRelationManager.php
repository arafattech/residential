<?php

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Support\Crm;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** The lead timeline: notes, calls, emails, visits, status changes. */
class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Timeline';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->options(collect(Crm::ACTIVITY_TYPES)->except('status_change')->all())->default('note')->required(),
            Textarea::make('body')->label('What happened')->required()->rows(4)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('d M Y H:i'),
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => Crm::ACTIVITY_TYPES[$state] ?? $state),
                TextColumn::make('body')->label('Details')->wrap(),
                TextColumn::make('user.name')->label('By')->placeholder('System'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add note / call / visit')->modalHeading('Add to timeline')->createAnother(false)
                    ->mutateDataUsing(fn (array $data) => $data + ['user_id' => auth()->id()]),
            ]);
    }
}
