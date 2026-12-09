<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\ProjectStatus;

/**
 * Ongoing, Upcoming, Completed ... The ProjectStatus model keeps the "Projects" part of the site menu and the website
 * cache in step when a status is saved or deleted, so nothing extra is needed here.
 */
class ProjectStatusResource extends Resource
{
    protected string $model = ProjectStatus::class;

    protected string $icon = 'tag';

    protected string $group = 'Website';

    protected int $sort = 65;

    protected string $defaultDirection = 'asc';

    public function columns(): array
    {
        return [
            Column::text('wagtail_id')->label('Wagtail ID')->sortable(),
            Column::text('name')->searchable(),
            Column::text('slug')->searchable(),
            Column::text('sort_order')->label('Order')->sortable(),
            Column::dateTime('created_at')->label('Created')->sortable()->toggleable(hiddenByDefault: true),
            Column::dateTime('updated_at')->label('Updated')->sortable()->toggleable(hiddenByDefault: true),
        ];
    }

    public function fields(): array
    {
        return [
            Field::text('name')->required()->max(60)->slugTarget(),
            Field::slug(60, 'Used in web addresses such as /projects/ongoing.'),
            Field::number('sort_order')->default(0),
        ];
    }
}
