<?php

namespace App\Filament\Resources\JobApplications;

use App\Filament\Resources\JobApplications\Pages\EditJobApplication;
use App\Filament\Resources\JobApplications\Pages\ListJobApplications;
use App\Models\JobApplication;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class JobApplicationResource extends Resource
{
    protected static ?string $model = JobApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 51;

    protected static ?string $navigationLabel = 'Job applications';

    private const STATUSES = ['new' => 'New', 'shortlisted' => 'Shortlisted', 'interview' => 'Interview', 'rejected' => 'Rejected', 'hired' => 'Hired'];

    public static function form(Schema $schema): Schema
    {
        $show = fn (string $label, callable $value) => Placeholder::make($label)->label($label)->content(fn (?JobApplication $record) => $record ? new HtmlString(e($value($record))) : '');

        return $schema->components([
            Section::make('Application')->columns(2)->schema([
                $show('Job', fn ($r) => $r->job_title ?: '-'),
                $show('Applied on', fn ($r) => $r->created_at?->format('d M Y H:i')),
                $show('Name', fn ($r) => $r->name),
                $show('Email', fn ($r) => $r->email),
                $show('Phone', fn ($r) => $r->phone ?: '-'),
                Placeholder::make('CV')->label('CV')->content(fn (?JobApplication $record) => $record
                    ? new HtmlString('<a href="'.e(route('admin.job-applications.cv', $record)).'" target="_blank" class="text-primary-600 underline">'.e($record->cv_name ?: 'Download CV').'</a>')
                    : ''),
                $show('Message', fn ($r) => $r->message ?: '-')->columnSpanFull(),
                Select::make('status')->options(self::STATUSES)->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Applied')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('job_title')->label('Job')->searchable()->limit(40),
                TextColumn::make('email')->searchable()->toggleable(),
                TextColumn::make('phone')->toggleable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($s) => self::STATUSES[$s] ?? $s)->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options(self::STATUSES)])
            ->recordActions([
                Action::make('cv')->label('CV')->icon('heroicon-o-arrow-down-tray')->url(fn (JobApplication $r) => route('admin.job-applications.cv', $r))->openUrlInNewTab(),
                EditAction::make()->label('Open'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobApplications::route('/'),
            'edit' => EditJobApplication::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Super Admin', 'Admin', 'Content Editor', 'Sales Manager']);
    }
}
