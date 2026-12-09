<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\TeamMember;

/** The people on the "Our Team" page. The list can be dragged into order (Reorder button); lower numbers come first. */
class TeamMemberResource extends Resource
{
    protected string $model = TeamMember::class;

    protected string $icon = 'groups';

    protected string $group = 'Website';

    protected int $sort = 40;

    protected ?string $reorderColumn = 'sort_order';

    public function columns(): array
    {
        return [
            Column::text('name')->searchable(),
            Column::text('designation')->label('Title'),
            Column::badge('group')->format(fn ($state) => $state === 'board' ? 'Board' : 'Senior'),
            Column::toggle('is_featured')->label('Featured'),
            Column::toggle('is_published')->label('Published'),
        ];
    }

    public function fields(): array
    {
        return [
            Field::section('Person', [
                Field::text('name')->required()->max(160)->slugTarget(),
                Field::slug(160),
                Field::text('designation')->label('Title')->max(160)->help('For example DIRECTOR, shown in olive under the name.'),
                Field::select('group', ['board' => 'Board of Directors', 'senior' => 'Senior Management Team'])
                    ->required()->default('board')->help('Which row of the Our Team page the person appears in.'),
                Field::toggle('is_featured')->label('Featured (large row at the top of the group)')
                    ->help('One person per group. Shows an inline paragraph with SHOW MORE.'),
                Field::toggle('is_published')->label('Published')->default(true),
                Field::number('sort_order')->default(0)->help('Lower numbers come first.'),
            ])->columns(2),
            Field::section('Photo and biography', [
                Field::image('image', 'Photo (portrait, about 4:5)', 'team'),
                Field::rich('bio', ['bold', 'italic', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])->label('Biography'),
            ]),
        ];
    }
}
