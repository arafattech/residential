<?php

namespace App\Admin\Resources;

use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\MenuItem;
use Illuminate\Http\Request;

/**
 * The site menu: top-level items and their sub-menu items in one list. Drag the rows (Reorder button) to put them in
 * order. The old admin made and edited items in a pop-up on the list page; here they have a normal create / edit page.
 */
class MenuItemResource extends Resource
{
    protected string $model = MenuItem::class;

    protected ?string $navLabel = 'Menu';

    protected string $icon = 'bars';

    protected string $group = 'Website';

    protected int $sort = 55;

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected ?string $reorderColumn = 'sort_order';

    protected array|false $perPage = false;

    protected bool $rowDelete = true;

    public function columns(): array
    {
        return [
            // sub-menu items are indented with a dash, top-level items are bold
            Column::html('label', function ($label, MenuItem $item) {
                return '<span class="cell-text'.($item->parent_id ? '' : ' is-bold').'">'.e(($item->parent_id ? '— ' : '').$label).'</span>';
            })->searchable(),
            Column::text('parent.label')->label('Parent'),
            Column::text('url')->label('Link'),
            Column::toggle('is_active')->label('Shown'),
        ];
    }

    public function fields(): array
    {
        return [
            Field::select('parent_id')->label('Parent item')
                ->help('Leave empty for a top-level item. Parent items usually have no link and just open their sub-menu.')
                ->relation(MenuItem::class, 'label', fn ($query) => $query->whereNull('parent_id')),
            Field::text('label')->required()->max(100),
            Field::text('url')->label('Link')
                ->help('Site path like /projects, or a full https:// address. Empty = no link.')->max(500),
            Field::toggle('open_in_new_tab')->label('Open in new tab'),
            Field::toggle('is_active')->label('Show in menu')->default(true)
                ->help('Off: the link leaves the menu and its page answers “not found”, even when the address is typed.'),
        ];
    }

    /** The old form carried these two as hidden inputs. They are set here instead, so they cannot be missing or stale. */
    public function mutateBeforeCreate(array $data, Request $request): array
    {
        $data['menu'] = 'main';
        $data['sort_order'] = (int) MenuItem::max('sort_order') + 1; // a new item goes to the end; dragging changes it later

        return $data;
    }
}
