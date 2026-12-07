<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    /** The form only edits some keys of `data`; keep the rest (imported fields) untouched. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['data']) && is_array($data['data'])) {
            $data['data'] = array_replace($this->getRecord()->data ?? [], array_filter($data['data'], fn ($v) => $v !== null));
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
