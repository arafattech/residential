<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Support\Crm;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lead')->label('Open original lead')->icon('heroicon-o-user-group')->color('gray')
                ->visible(fn () => (bool) $this->record->lead_id)
                ->url(fn () => LeadResource::getUrl('edit', ['record' => $this->record->lead_id])),
            DeleteAction::make()->visible(fn () => Crm::canDelete(auth()->user())),
        ];
    }
}
