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
use Spatie\Permission\Models\Role;

/** The people who can sign in to the admin, and what they may do (their roles). For whoever was given Users on the Roles page. */
class UserResource extends Resource
{
    private const PASSWORD_HELP = 'On edit, leave empty to keep the current password.';

    protected string $model = User::class;

    protected string $icon = 'user';

    protected string $group = 'System';

    protected int $sort = 10;

    protected array $defaultRoles = ['Admin'];

    protected string $defaultSort = 'id';

    protected string $defaultDirection = 'asc';

    /**
     * Somebody who has a role the signed in person may not manage (see Access::manageableRoles: always Super Admin, and
     * any role that can do more than they can) is not theirs to see or change. This is the query of the list AND of
     * every single page (edit, save, delete), so such an account cannot be reached by typing its address either, and
     * nobody can take over a stronger account by changing its password.
     */
    public function query(): Builder
    {
        $query = parent::query();
        $actor = auth()->user();

        if (! $actor?->hasRole(Access::SUPER_ADMIN)) {
            $allowed = Access::manageableRoles($actor)->modelKeys();
            $query->whereDoesntHave('roles', fn ($q) => $q->whereNotIn('roles.id', $allowed));
        }

        return $query;
    }

    public function columns(): array
    {
        return [
            Column::text('name')->searchable(),
            Column::text('email')->label('Email address')->searchable(),
            // one badge per role; "roles.name" also makes the list load the roles in one query
            Column::html('roles.name', fn ($value, User $user) => $user->roles->sortBy('name')
                ->map(fn (Role $role) => '<span class="badge">'.e($role->name).'</span>')->implode(' '))->label('Roles'),
            Column::dateTime('created_at', 'M j, Y H:i:s')->sortable()->toggleable(hiddenByDefault: true),
            Column::dateTime('updated_at', 'M j, Y H:i:s')->sortable()->toggleable(hiddenByDefault: true),
        ];
    }

    public function fields(): array
    {
        return [
            Field::text('name')->required()->max(120),
            // 255 is the size of the column; the old form had no limit and a longer address was a database error
            Field::email('email')->label('Email address')->required()->unique()->max(255),
            // the password is needed to create a user, optional to edit one: two versions of the same field, one per page
            Field::password('password')->required()->reveal()->help(self::PASSWORD_HELP)->visible(fn ($record, string $operation) => $operation === 'create'),
            Field::password('password')->reveal()->help(self::PASSWORD_HELP)->visible(fn ($record, string $operation) => $operation === 'edit'),
            // not virtual: the framework then checks the picked ids against the list below (required, and only roles this
            // person may give). Its value is read from the user's roles, and written by afterSave, not by a column.
            Field::select('roles', fn () => $this->assignableRoles())->multiple()->required()
                ->set('stateUsing', fn (Model|array $user) => $user instanceof Model ? $user->roles->pluck('id')->all() : []),
        ];
    }

    public function mutateBeforeCreate(array $data, Request $request): array
    {
        unset($data['roles']); // not a column, afterSave gives the roles

        return $data;
    }

    /** An empty password on edit means "keep the current one". */
    public function mutateBeforeSave(array $data, Model $record, Request $request): array
    {
        unset($data['roles']);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }

    /** The picked roles are the roles of the user, no more and no less. */
    public function afterSave(Model $record, Request $request, string $operation): void
    {
        $ids = array_map('intval', (array) $request->input('roles', []));

        $record->syncRoles(Role::query()->whereKey($ids)->get());
    }

    /**
     * id => name of the roles the signed in person may give: a Super Admin any, everybody else the roles that do not
     * carry more than they have (never Super Admin). The form checks the picked ids against this list, so a crafted
     * request cannot add another role either.
     *
     * @return array<int, string>
     */
    private function assignableRoles(): array
    {
        return Access::manageableRoles(auth()->user())->pluck('name', 'id')->all();
    }
}
