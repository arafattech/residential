<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardRange;
use App\Models\User;
use App\Support\Crm;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

/** Who got how many leads and how many they closed (managers and admins). */
class TeamPerformance extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Crm::seesAll(auth()->user());
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Sales team in this period')
            ->query(function () {
                $r = DashboardRange::resolve($this->pageFilters);
                $range = [$r['from'], $r['to']];

                return User::query()->role(['Sales Agent', 'Sales Manager'])
                    ->withCount([
                        'leads as got' => fn ($q) => $q->whereBetween('created_at', $range),
                        'leads as won' => fn ($q) => $q->where('status', 'won')->whereBetween('updated_at', $range),
                        'leads as lost' => fn ($q) => $q->where('status', 'lost')->whereBetween('updated_at', $range),
                        'leads as open' => fn ($q) => $q->whereNotIn('status', ['won', 'lost']),
                    ])->orderByDesc('got');
            })
            ->columns([
                TextColumn::make('name')->label('Person'),
                TextColumn::make('got')->label('Leads received')->numeric(),
                TextColumn::make('won')->label('Won')->numeric()->color('success'),
                TextColumn::make('lost')->label('Lost')->numeric()->color('danger'),
                TextColumn::make('rate')->label('Win rate')->state(fn (User $r) => ($r->won + $r->lost) > 0 ? round($r->won / ($r->won + $r->lost) * 100).'%' : '—'),
                TextColumn::make('open')->label('Open now')->numeric(),
            ])
            ->emptyStateHeading('No sales people yet')
            ->paginated(false);
    }
}
