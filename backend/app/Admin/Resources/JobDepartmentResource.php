<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\JobDepartment;

/** The departments jobs belong to (the filter on the careers page). Simple CRUD, rows can be dragged into order. */
class JobDepartmentResource extends Resource
{
    protected string $model = JobDepartment::class;

    protected string $icon = 'building';

    protected string $group = 'Careers';

    protected int $sort = 30;

    protected ?string $reorderColumn = 'sort_order';

    public function columns(): array
    {
        return [
            Column::text('name')->searchable(),
            Column::count('jobs', 'Jobs'),
        ];
    }

    public function fields(): array
    {
        return [
            Field::text('name')->required()->max(120)->slugTarget(),
            Field::slug(120),
            // the column is unsigned, so a negative number would be a database error instead of a message
            Field::number('sort_order')->default(0)->range(0)->help('Lower numbers come first in the filter.'),
        ];
    }
}
