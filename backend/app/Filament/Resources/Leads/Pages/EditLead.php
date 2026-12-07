<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Customer;
use App\Support\Crm;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditLead extends EditRecord
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('convert')->label('Convert to customer')->icon('heroicon-o-check-badge')->color('success')
                ->visible(fn () => ! $this->record->customer)
                ->requiresConfirmation()->modalDescription('Creates a customer from this lead and marks the lead as Won.')
                ->action(function () {
                    $lead = $this->record;
                    $customer = Customer::create([
                        'lead_id' => $lead->id, 'name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone,
                        'project_id' => $lead->project_id, 'converted_by' => auth()->id(),
                    ]);
                    $lead->update(['status' => 'won']);
                    $lead->activities()->create(['user_id' => auth()->id(), 'type' => 'note', 'body' => 'Converted to customer']);
                    $this->refreshFormData(['status']);
                    Notification::make()->title('Customer created')->success()
                        ->actions([Action::make('view')->label('Open customer')->url(CustomerResource::getUrl('edit', ['record' => $customer]))])->send();
                }),
            Action::make('customer')->label('Open customer')->icon('heroicon-o-user')->color('gray')
                ->visible(fn () => (bool) $this->record->customer)
                ->url(fn () => CustomerResource::getUrl('edit', ['record' => $this->record->customer])),
            DeleteAction::make()->visible(fn () => Crm::canDelete(auth()->user())),
        ];
    }
}
