<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\Location;

class LocationResource extends Resource
{
    protected string $model = Location::class;

    protected string $icon = 'map-pin';

    protected string $group = 'Website';

    protected int $sort = 60;

    protected string $defaultDirection = 'asc';

    public function columns(): array
    {
        return [
            Column::text('wagtail_id')->label('Wagtail ID')->sortable(),
            Column::text('name')->searchable()->bold(),
            Column::text('slug')->searchable(),
            Column::text('sort_order')->label('Order')->sortable(),
            Column::dateTime('created_at')->label('Created')->sortable()->toggleable(hiddenByDefault: true),
            Column::dateTime('updated_at')->label('Updated')->sortable()->toggleable(hiddenByDefault: true),
        ];
    }

    public function fields(): array
    {
        return [
            Field::text('name')->required()->max(80)->slugTarget(),
            Field::slug(80, 'Used in the address /projects/location/your-slug.'),
            Field::number('sort_order')->default(0),
        ];
    }
}
