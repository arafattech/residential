<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Support\Crm;
use Filament\Resources\Pages\CreateRecord;

class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    /** A Sales Agent who adds a lead owns it (otherwise round-robin would hand it to someone else). */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! Crm::seesAll(auth()->user())) {
            $data['assigned_to'] = auth()->id();
        }

        return $data;
    }
}
