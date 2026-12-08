<?php

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Models\LeadTask;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Follow-up tasks with a due date. */
class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';

    protected static ?string $title = 'Follow-up tasks';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Task')->required()->maxLength(190)->columnSpanFull(),
            DateTimePicker::make('due_at')->label('Due')->seconds(false)->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_at')
            ->columns([
                TextColumn::make('title')->label('Task')->wrap(),
                TextColumn::make('due_at')->label('Due')->dateTime('d M Y H:i')->sortable()
                    ->color(fn (LeadTask $r) => ! $r->done_at && $r->due_at?->isPast() ? 'danger' : null),
                TextColumn::make('done_at')->label('Done')->dateTime('d M Y H:i')->placeholder('Open'),
                TextColumn::make('user.name')->label('Owner')->placeholder('-'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add follow-up')->modalHeading('New follow-up task')->createAnother(false)
                    ->mutateDataUsing(fn (array $data) => $data + ['user_id' => $this->getOwnerRecord()->assigned_to ?: auth()->id()]),
            ])
            ->recordActions([
                Action::make('done')->label('Mark done')->icon('heroicon-o-check')->color('success')
                    ->visible(fn (LeadTask $r) => ! $r->done_at)
                    ->action(function (LeadTask $r) {
                        $r->update(['done_at' => now()]);
                        $r->lead->activities()->create(['user_id' => auth()->id(), 'type' => 'note', 'body' => 'Task done: '.$r->title]);
                    }),
                DeleteAction::make(),
            ]);
    }
}
