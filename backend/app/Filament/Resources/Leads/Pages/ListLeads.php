<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Support\Crm;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->visible(fn () => Crm::seesAll(auth()->user()))
                ->action(fn () => $this->streamCsv($this->getFilteredSortedTableQuery())),
            CreateAction::make(),
        ];
    }

    /** CSV of whatever the list currently shows (filters and search applied). */
    private function streamCsv(Builder $query)
    {
        $name = 'leads-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8
            fputcsv($out, ['ID', 'Received', 'Type', 'Status', 'Name', 'Phone', 'Email', 'Project', 'Assigned to', 'Source', 'Budget', 'Land address', 'Land size', 'Message']);
            $query->with(['project:id,name', 'assignee:id,name'])->reorder('id')->chunk(500, function ($leads) use ($out) {
                foreach ($leads as $l) {
                    fputcsv($out, array_map(fn ($v) => self::safe($v), [
                        $l->id, $l->created_at?->format('Y-m-d H:i'), Crm::TYPES[$l->type] ?? $l->type, Crm::STATUSES[$l->status] ?? $l->status,
                        $l->name, $l->phone, $l->email, $l->project?->name, $l->assignee?->name, $l->source, $l->budget, $l->land_address, $l->land_size, $l->message,
                    ]));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stops a cell such as "=cmd()" from running as a formula when the CSV is opened in Excel. */
    private static function safe(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }
}
