<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\LeadTask;
use App\Support\Crm;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class DueFollowUps extends TableWidget
{
    protected static ?int $sort = 9;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Crm::sees(auth()->user());
    }

    public function table(Table $table): Table
    {
        $u = auth()->user();

        return $table
            ->heading(Crm::seesAll($u) ? 'Follow-ups due (all)' : 'My follow-ups due')
            ->query(fn () => LeadTask::query()->with(['lead', 'user'])->whereNull('done_at')->whereNotNull('due_at')->where('due_at', '<=', now()->addDays(2))
                ->when(! Crm::seesAll($u), fn ($q) => $q->where('user_id', $u->id))->orderBy('due_at'))
            ->columns([
                TextColumn::make('due_at')->label('Due')->dateTime('d M H:i')->color(fn (LeadTask $r) => $r->due_at->isPast() ? 'danger' : 'warning'),
                TextColumn::make('title')->label('Task')->wrap(),
                TextColumn::make('lead.name')->label('Lead'),
                TextColumn::make('user.name')->label('Owner')->visible(fn () => Crm::seesAll(auth()->user())),
            ])
            ->recordActions([Action::make('open')->label('Open lead')->url(fn (LeadTask $r) => LeadResource::getUrl('edit', ['record' => $r->lead_id]))])
            ->emptyStateHeading('Nothing due')->paginated([5, 10]);
    }
}
