<?php

namespace App\Admin;

use App\Admin\Form\Field;
use App\Admin\Support\Action;
use App\Admin\Table\BulkAction;
use App\Admin\Table\Column;
use App\Admin\Table\Filter;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * One kind of record the admin manages (projects, news posts, leads ...). A resource only DESCRIBES things:
 * its columns, filters, form fields, who may open it. The list, the form, saving, deleting, the toasts and the
 * confirm dialog are all done once, by ResourceController and the shared views, so every resource behaves the same.
 *
 * Drop a class in app/Admin/Resources/ and it shows up in the menu and gets its routes (see Registry).
 */
abstract class Resource
{
    /** @var class-string<Model> */
    protected string $model;

    protected ?string $slug = null;

    protected ?string $label = null;

    protected ?string $plural = null;

    protected ?string $navLabel = null;

    protected string $icon = 'squares';

    protected string $group = 'Website';

    protected int $sort = 100;

    /** @var list<string> built-in roles that start with every action of this resource (see defaultAccess) */
    protected array $defaultRoles = ['Admin', 'Content Editor'];

    protected string $defaultSort = 'id';

    protected string $defaultDirection = 'desc';

    /** A number column the rows can be dragged into order by. */
    protected ?string $reorderColumn = null;

    /** Page sizes of the list; false = no paging. @var list<int>|false */
    protected array|false $perPage = [20, 50, 100];

    protected bool $creatable = true;

    protected bool $editable = true;

    protected bool $deletable = true;

    /** "Delete selected" in the list. Off for a resource that is deleted one record at a time (customers, applications). */
    protected bool $bulkDeletable = true;

    /** A delete button on every row of the list (besides the one on the edit page). */
    protected bool $rowDelete = false;

    /** Columns of the grid of top-level fields (fields outside a section). */
    protected int $formColumns = 2;

    // ---- naming -------------------------------------------------------------------------------------------------

    public function model(): string
    {
        return $this->model;
    }

    public function slug(): string
    {
        return $this->slug ?? Str::kebab(Str::plural(class_basename($this->model)));
    }

    /** "team member" */
    public function label(): string
    {
        return $this->label ?? Str::lower(Str::headline(class_basename($this->model)));
    }

    /** "team members" */
    public function plural(): string
    {
        return $this->plural ?? Str::plural($this->label());
    }

    public function navLabel(): string
    {
        return $this->navLabel ?? Str::ucfirst($this->plural());
    }

    public function icon(): string
    {
        return $this->icon;
    }

    public function group(): string
    {
        return $this->group;
    }

    public function sort(): int
    {
        return $this->sort;
    }

    public function reorderColumn(): ?string
    {
        return $this->reorderColumn;
    }

    public function perPage(): array|false
    {
        return $this->perPage;
    }

    public function rowDelete(): bool
    {
        return $this->rowDelete;
    }

    public function formColumns(): int
    {
        return $this->formColumns;
    }

    /** Small number next to the menu entry (for example new leads), or null. */
    public function navBadge(?User $user): ?string
    {
        return null;
    }

    public function navBadgeTitle(): ?string
    {
        return null;
    }

    // ---- who may do what ----------------------------------------------------------------------------------------

    /** The permission for an action (view, create, edit, delete) or an ability of abilities(): "pages.edit". */
    public function permission(string $ability): string
    {
        return $this->slug().'.'.$ability;
    }

    /** What a role can be given here, from the flags above: view always, and create, edit, delete when the resource has them. @return list<string> */
    public function actions(): array
    {
        return array_values(array_filter([
            'view', $this->creatable ? 'create' : null, $this->editable ? 'edit' : null, $this->deletable ? 'delete' : null,
        ]));
    }

    /** More things a role can be given for this resource (leads: see every lead). ability => what it allows. @return array<string, string> */
    public function abilities(): array
    {
        return [];
    }

    /** A short name for an ability, for the overview table of the Roles page (the long text of abilities() does not fit). ability => name. @return array<string, string> */
    public function abilityLabels(): array
    {
        return [];
    }

    /** The abilities() that only say what a person is (someone who gets leads) and give no power. @return list<string> */
    public function flags(): array
    {
        return [];
    }

    /**
     * What each built-in role starts with here: role => actions and abilities. Only used to set the built-in roles up
     * (see Access::defaults); from then on the Roles page decides.
     *
     * @return array<string, list<string>>
     */
    public function defaultAccess(): array
    {
        return array_fill_keys($this->defaultRoles, $this->actions());
    }

    public function canAccess(?User $user): bool
    {
        return Access::can($user, $this->permission('view'));
    }

    public function canCreate(?User $user): bool
    {
        return $this->creatable && Access::can($user, $this->permission('create'));
    }

    public function canEdit(?User $user, ?Model $record = null): bool
    {
        return $this->editable && Access::can($user, $this->permission('edit'));
    }

    public function canDelete(?User $user, ?Model $record = null): bool
    {
        return $this->deletable && Access::can($user, $this->permission('delete'));
    }

    public function canBulkDelete(?User $user): bool
    {
        return $this->bulkDeletable && $this->canDelete($user);
    }

    // ---- data ---------------------------------------------------------------------------------------------------

    /** The rows this person may see at all (for example only their own leads). */
    public function query(): Builder
    {
        return $this->model::query();
    }

    /** @return list<Column> */
    public function columns(): array
    {
        return [];
    }

    /** @return list<Filter> */
    public function filters(): array
    {
        return [];
    }

    /** @return list<BulkAction> */
    public function bulkActions(): array
    {
        return [];
    }

    /** @return list<Field> */
    public function fields(): array
    {
        return [];
    }

    /** Extra buttons on top of the list. @return list<Action> */
    public function listActions(): array
    {
        return [];
    }

    /** Extra buttons on top of the edit page. @return list<Action> */
    public function recordActions(Model $record): array
    {
        return [];
    }

    /** Blade view shown under the list (roles: who can do what), or null. */
    public function indexFooterView(): ?string
    {
        return null;
    }

    /** @return array<string, mixed> extra data for the list footer view */
    public function indexFooterData(): array
    {
        return [];
    }

    /** Blade view shown under the form on the edit page (leads: timeline and tasks), or null. */
    public function editFooterView(): ?string
    {
        return null;
    }

    /** @return array<string, mixed> extra data for the edit footer view */
    public function editFooterData(Model $record): array
    {
        return [];
    }

    // ---- hooks (override when a resource needs them) ------------------------------------------------------------

    /** Extra routes of this resource, registered inside its route group (names become admin.<slug>.<name>). */
    public function routes(): void {}

    /** @param  array<string, mixed>  $data */
    public function mutateBeforeCreate(array $data, Request $request): array
    {
        return $data;
    }

    /** @param  array<string, mixed>  $data */
    public function mutateBeforeSave(array $data, Model $record, Request $request): array
    {
        return $data;
    }

    public function afterSave(Model $record, Request $request, string $operation): void {}

    /** A switch in the list was flipped. Return a toast (see Toast::make) to show instead of the usual "saved", or null. */
    public function toggled(Model $record, string $field, bool $state): ?array
    {
        return null;
    }

    public function redirectAfterSave(Model $record, string $operation): string
    {
        return $this->url('index');
    }

    // ---- urls ---------------------------------------------------------------------------------------------------

    public function routeName(string $action): string
    {
        return 'admin.'.$this->slug().'.'.$action;
    }

    public function url(string $action, Model|int|string|null $record = null, array $query = []): string
    {
        $params = $record === null ? [] : ['record' => $record instanceof Model ? $record->getKey() : $record];

        return route($this->routeName($action), $params + $query);
    }

    // ---- helpers used by the controller and the views -----------------------------------------------------------

    /** @return list<Column> */
    public function visibleColumns(): array
    {
        return array_values(array_filter($this->columns(), fn (Column $c) => $c->isVisible()));
    }

    /** @return list<Filter> */
    public function visibleFilters(): array
    {
        return array_values(array_filter($this->filters(), fn (Filter $f) => $f->isVisible()));
    }

    /** Names of the columns that are switches. @return list<string> */
    public function toggleFields(): array
    {
        return array_values(array_map(fn (Column $c) => $c->name, array_filter($this->columns(), fn (Column $c) => $c->type === 'toggle')));
    }

    /** The list query with search, filters, sorting and the relations the columns need. */
    public function indexQuery(Request $request, bool $unordered = false): Builder
    {
        $q = $this->query();
        $model = new $this->model;
        $columns = $this->visibleColumns();

        foreach ($columns as $c) {
            if ($c->countsRelation) {
                $q->withCount($c->countsRelation);
            } elseif (str_contains($c->name, '.') && $this->isRelation($model, Str::before($c->name, '.'))) {
                $q->with(Str::before($c->name, '.'));
            }
        }

        $term = trim((string) $request->query('search', ''));
        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $q->where(function (Builder $w) use ($columns, $model, $like) {
                foreach ($columns as $c) {
                    if (! $c->searchable) {
                        continue;
                    }
                    if (str_contains($c->name, '.') && $this->isRelation($model, Str::before($c->name, '.'))) {
                        $w->orWhereHas(Str::before($c->name, '.'), fn ($x) => $x->where(Str::after($c->name, '.'), 'like', $like));
                    } else {
                        $w->orWhere($model->qualifyColumn($c->name), 'like', $like);
                    }
                }
            });
        }

        foreach ($this->visibleFilters() as $f) {
            $f->apply($q, $request->input('filters.'.$f->name));
        }

        if (! $unordered) {
            $this->applySort($q, $request, $columns, $model);
        }

        return $q;
    }

    /** @param  list<Column>  $columns */
    private function applySort(Builder $q, Request $request, array $columns, Model $model): void
    {
        $sort = (string) $request->query('sort', '');
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $column = collect($columns)->first(fn (Column $c) => $c->sortable && $c->name === $sort);

        if (! $column) {
            $q->orderBy($model->qualifyColumn($this->reorderColumn ?? $this->defaultSort), $this->reorderColumn ? 'asc' : $this->defaultDirection);
            if ($this->reorderColumn) {
                $q->orderBy($model->getQualifiedKeyName());
            }

            return;
        }

        if (str_contains($column->name, '.') && $this->isRelation($model, Str::before($column->name, '.'))) {
            $relation = $model->{Str::before($column->name, '.')}();
            if ($relation instanceof BelongsTo) {
                $related = $relation->getRelated();
                $q->orderBy($related->newQuery()->select($related->qualifyColumn(Str::after($column->name, '.')))
                    ->whereColumn($relation->getQualifiedOwnerKeyName(), $relation->getQualifiedForeignKeyName())->limit(1), $dir);

                return;
            }
        }
        $q->orderBy($model->qualifyColumn($column->name), $dir);
    }

    private function isRelation(Model $model, string $name): bool
    {
        return method_exists($model, $name);
    }
}
