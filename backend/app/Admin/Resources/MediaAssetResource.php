<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\MediaAsset;

/**
 * The pictures imported from the old CMS. Read-only, exactly like the old admin ("Phase 1 read-only": there is no
 * create, edit or delete). The form below is the old one, ready for when editing is switched on ($editable = true).
 */
class MediaAssetResource extends Resource
{
    protected string $model = MediaAsset::class;

    protected string $icon = 'stack';

    protected string $group = 'Website';

    protected int $sort = 90;

    protected string $defaultDirection = 'asc';

    protected bool $creatable = false;

    protected bool $editable = false;

    protected bool $deletable = false;

    public function columns(): array
    {
        return [
            $this->number('wagtail_id')->label('Wagtail ID'),
            Column::text('title')->searchable(),
            Column::text('alt')->searchable(),
            Column::text('path')->searchable(),
            Column::text('source_url')->searchable(),
            $this->number('width'),
            $this->number('height'),
            $this->number('bytes'),
            Column::dateTime('created_at')->label('Created')->sortable()->toggleable(hiddenByDefault: true),
            Column::dateTime('updated_at')->label('Updated')->sortable()->toggleable(hiddenByDefault: true),
        ];
    }

    public function fields(): array
    {
        return [
            Field::number('wagtail_id'),
            Field::text('title'),
            Field::text('alt'),
            Field::text('path'),
            Field::url('source_url'),
            Field::number('width'),
            Field::number('height'),
            Field::number('bytes'),
        ];
    }

    /** A sortable number column written with thousands separators (2,835). */
    private function number(string $name): Column
    {
        return Column::text($name)->sortable()->format(fn ($v) => $v === null ? null : number_format((float) $v));
    }
}
