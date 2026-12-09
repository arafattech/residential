<?php

namespace App\Admin\Resources;

use App\Admin\Access;
use App\Admin\Form\Field;
use App\Admin\Resource;
use App\Admin\Table\Column;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * The roles, and what each one may do: make a role, tick what it is allowed (the grid is built from the resources, see
 * Access::areas()), give it to people on the Users page. Only a Super Admin opens this: a role can hand out anything, so
 * whoever may edit roles could give themselves everything.
 */
class RoleResource extends Resource
{
    protected string $model = Role::class;

    protected string $icon = 'shield';

    protected string $group = 'System';

    protected int $sort = 15; // right below Users (10)

    protected array $defaultRoles = [];

    protected string $defaultSort = 'id';

    protected string $defaultDirection = 'asc'; // the built-in roles first, then the ones that were made

    protected array|false $perPage = false; // a handful of roles

    protected bool $bulkDeletable = false;

    protected int $formColumns = 1;

    public function query(): Builder
    {
        return parent::query()->where('guard_name', 'web');
    }

    /** Not something a role can be given (that is what this page does), so it has no row in the grid. */
    public function actions(): array
    {
        return [];
    }

    // ---- who may do what: Super Admin only ----------------------------------------------------------------------

    public function canAccess(?User $user): bool
    {
        return (bool) $user?->hasRole(Access::SUPER_ADMIN);
    }

    public function canCreate(?User $user): bool
    {
        return $this->canAccess($user);
    }

    /** Super Admin may do everything whatever is ticked, so its role has nothing to set (and nobody can empty it by mistake). */
    public function canEdit(?User $user, ?Model $record = null): bool
    {
        return $this->canAccess($user) && $record?->name !== Access::SUPER_ADMIN;
    }

    /** Super Admin and Admin stay (Access::KEPT). A role people still have stays too, until they have another one. */
    public function canDelete(?User $user, ?Model $record = null): bool
    {
        return $this->canAccess($user) && $record !== null && ! Access::isKept($record->name) && ! $record->users()->exists();
    }

    // ---- the list -----------------------------------------------------------------------------------------------

    public function columns(): array
    {
        return [
            Column::html('name', fn ($name, Role $role) => '<strong>'.e($role->name).'</strong>'
                .(Access::isBuiltIn($role->name) ? ' <span class="badge">Built-in</span>' : ''))->label('Role')->searchable(),
            Column::count('users', 'People'),
            // "permissions.name" also makes the list load the permissions in one query
            Column::html('permissions.name', fn ($name, Role $role) => $this->summary($role))->label('Can use'),
        ];
    }

    /** How much a role gets and where: "67 of 69" and the areas it gets into, in the order of the menu ("Leads, Customers, Pages and 4 more"). */
    private function summary(Role $role): string
    {
        if ($role->name === Access::SUPER_ADMIN) {
            return '<span class="badge badge-success">Everything</span>';
        }

        $has = $role->permissions->map(fn ($permission) => Str::before($permission->name, '.'))->flip();
        $labels = collect(Access::areas())->filter(fn ($area, $key) => $has->has($key))->pluck('label')->values();

        if ($labels->isEmpty()) {
            return '<span class="muted">Nothing yet</span>';
        }
        $shown = $labels->take(6)->map(fn ($label) => e($label))->implode(', ');
        $more = $labels->count() - 6;

        return '<span class="badge badge-primary" title="Permissions this role has, of all there are">'.$role->permissions->count().' of '.count(Access::names()).'</span> '
            .'<span title="'.e($labels->implode(', ')).'">'.$shown.($more > 0 ? ' and '.$more.' more' : '').'</span>';
    }

    /** Under the list: who can do what, area by area. */
    public function indexFooterView(): ?string
    {
        return 'admin.roles.overview';
    }

    public function indexFooterData(): array
    {
        $roles = Role::query()->where('guard_name', 'web')->where('name', '!=', Access::SUPER_ADMIN)->with('permissions:id,name')->orderBy('id')->get();

        return [
            'roles' => $roles,
            'granted' => $roles->mapWithKeys(fn (Role $role) => [$role->id => $role->permissions->pluck('name')->flip()->all()])->all(),
            'areas' => Access::areas(),
        ];
    }

    // ---- the form -----------------------------------------------------------------------------------------------

    public function fields(): array
    {
        return [
            Field::section('Role', [
                // a built-in role keeps its name, so this is only there for a new role and the ones that were made
                Field::text('name')->required()->max(60)->unique()
                    ->help('What you see when you give somebody a role, for example "Blog writer" or "Support".')
                    ->visible(fn (?Model $role) => ! $this->isBuiltIn($role)),
                Field::placeholder('about', fn (?Model $role) => $this->about($role))
                    ->visible(fn (?Model $role) => $role?->exists === true),
            ]),
            Field::section('What people with this role may do', [
                // not a column: the framework checks the ticked names, afterSave saves them (see Access::give)
                Field::permissions('permissions')->label('')
                    ->set('stateUsing', fn (Model|array $role) => $role instanceof Model ? $role->permissions->pluck('name')->all() : []),
            ])->description('Tick what is allowed. View comes first: nothing else of an area works without it, so it is ticked for you.'),
        ];
    }

    /** True for a role that exists and came with the install (its name cannot change). */
    private function isBuiltIn(?Model $role): bool
    {
        return $role?->exists === true && Access::isBuiltIn($role->name);
    }

    private function about(?Model $role): string
    {
        if (! $role?->exists) {
            return '';
        }
        $people = $role->users()->count();
        $who = $people === 1 ? '1 person has' : $people.' people have';

        return match (true) {
            $role->name === Access::SUPER_ADMIN => 'Super Admin may do everything, whatever is ticked. It cannot be changed or deleted.',
            Access::isKept($role->name) => '"'.$role->name.'" is a built-in role that stays: its name cannot change and it cannot be deleted. What it may do is up to you.',
            $this->isBuiltIn($role) && $people > 0 => '"'.$role->name.'" is a built-in role: its name stays and what it may do is up to you. '.$who.' it: give them another role (Users) before you delete it.',
            $this->isBuiltIn($role) => '"'.$role->name.'" is a built-in role: its name stays and what it may do is up to you. Nobody has it, so it can be deleted.',
            $people > 0 => $who.' this role. Give them another role (Users) before you delete it.',
            default => 'Nobody has this role yet. Give it to people on the Users page.',
        };
    }

    // ---- saving -------------------------------------------------------------------------------------------------

    public function mutateBeforeCreate(array $data, Request $request): array
    {
        unset($data['permissions']); // not a column, afterSave gives them

        return $data + ['guard_name' => 'web'];
    }

    public function mutateBeforeSave(array $data, Model $record, Request $request): array
    {
        unset($data['permissions']);

        return $data;
    }

    /** The ticked permissions are the permissions of the role, no more and no less. */
    public function afterSave(Model $record, Request $request, string $operation): void
    {
        Access::give($record, (array) $request->input('permissions', []));
    }
}
