<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
use App\Models\Project;
use App\Support\Crm;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Leads that were won and converted. */
class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(160),
                TextInput::make('phone')->tel()->maxLength(50),
                TextInput::make('email')->email()->maxLength(160),
                Select::make('project_id')->label('Project')->options(fn () => Project::query()->orderBy('name')->pluck('name', 'id')->all())->searchable()->placeholder('None'),
                Textarea::make('notes')->rows(5)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('created_at')->label('Converted')->dateTime('d M Y')->sortable(),
            TextColumn::make('name')->searchable(),
            TextColumn::make('phone')->searchable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('project.name')->label('Project'),
            TextColumn::make('convertedBy.name')->label('Converted by')->placeholder('-'),
        ])->recordActions([EditAction::make()]);
    }

    public static function getEloquentQuery(): Builder
    {
        $q = parent::getEloquentQuery();
        $u = auth()->user();

        // An agent sees the customers that came from their own leads.
        return Crm::seesAll($u) ? $q : $q->whereHas('lead', fn ($l) => $l->where('assigned_to', $u?->id ?? 0));
    }

    public static function getPages(): array
    {
        return ['index' => ListCustomers::route('/'), 'edit' => EditCustomer::route('/{record}/edit')];
    }

    public static function canAccess(): bool
    {
        return Crm::sees(auth()->user());
    }

    public static function canCreate(): bool
    {
        return false; // customers come from "Convert to customer" on a lead
    }

    public static function canDelete(Model $record): bool
    {
        return Crm::canDelete(auth()->user());
    }
}
