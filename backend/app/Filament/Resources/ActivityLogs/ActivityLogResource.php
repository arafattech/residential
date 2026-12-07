<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/** Read-only audit trail: who changed what, and when. Admins only. */
class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Audit log';

    protected static ?string $modelLabel = 'log entry';

    protected static ?int $navigationSort = 90;

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('created_at')->label('When')->dateTime('d M Y H:i:s')->sortable(),
            TextColumn::make('causer.name')->label('Who')->placeholder('System / website'),
            TextColumn::make('log_name')->label('Area')->badge(),
            TextColumn::make('event')->badge(),
            TextColumn::make('subject_type')->label('Record')->formatStateUsing(fn ($state, Activity $r) => class_basename((string) $state).' #'.$r->subject_id),
            TextColumn::make('changes')->label('Changes')->state(function (Activity $r) {
                $c = $r->changes();
                $old = $c['old'] ?? [];

                return collect($c['attributes'] ?? [])->map(fn ($v, $k) => $k.': '.(array_key_exists($k, $old) ? $old[$k].' → ' : '').(is_array($v) ? json_encode($v) : $v))->implode('; ');
            })->wrap()->limit(160),
        ])->filters([
            SelectFilter::make('log_name')->label('Area')->options(fn () => Activity::query()->distinct()->pluck('log_name', 'log_name')->all()),
            SelectFilter::make('event')->options(['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted']),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListActivityLogs::route('/')];
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin']);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
