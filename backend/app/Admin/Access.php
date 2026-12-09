<?php

namespace App\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Who may do what in the admin, in one place.
 *
 * What a person may do comes from the permissions of their roles, named "<area>.<ability>" (pages.edit, leads.view-all).
 * An area is a resource (Pages, Leads ...) or a part of the admin that is not one (Site settings, Dashboard). The Roles
 * page (Super Admin only) lists every area and ability and saves the ticked ones on a role. Super Admin needs no
 * permissions: it may do everything. Nothing else in the admin looks at role names.
 *
 *   Access::can($user, 'pages.edit')            a check (resources do theirs through Resource::canEdit() and friends)
 *   Access::areas()                             the grid of the Roles page, built from the resources
 *   Access::holders('leads.receive')            the people who carry a permission
 *
 * The five built-in roles start with the permissions their resources name in Resource::defaultAccess(), so a fresh
 * install (and the migration on an existing one) behaves like it always did until somebody changes a role.
 */
class Access
{
    public const SUPER_ADMIN = 'Super Admin';

    /** Roles every install starts with. Their names stay; what they may do can be changed. */
    public const BUILT_IN = [self::SUPER_ADMIN, 'Admin', 'Content Editor', 'Sales Manager', 'Sales Agent'];

    /** Built-in roles that are never deleted: Super Admin (everything hangs on it) and Admin (the one who runs the site). The other built-in roles can be. */
    public const KEPT = [self::SUPER_ADMIN, 'Admin'];

    /** The columns of the grid, in order. */
    public const ACTIONS = ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete'];

    /**
     * Areas that are not resources. label, group (a group of the menu), sort, actions (of ACTIONS), extras (ability =>
     * what it allows), labels (ability => short name, for the overview table), flags (extras that only say what a person
     * is and give no power) and the built-in roles' defaults.
     */
    private const OTHER = [
        'dashboard' => [
            'label' => 'Dashboard', 'group' => 'System', 'sort' => 5, 'actions' => [],
            'extras' => ['overview' => 'See the site numbers: projects by status, site statistics, latest applications'],
            'labels' => ['overview' => 'Site numbers'],
            'defaults' => ['Admin' => ['overview']],
        ],
        'site-settings' => [
            'label' => 'Site settings', 'group' => 'System', 'sort' => 90, 'actions' => ['view', 'edit'], 'extras' => [],
            'defaults' => ['Admin' => ['view', 'edit']],
        ],
        'uploads' => [
            'label' => 'Pictures and files', 'group' => 'Website', 'sort' => 95, 'actions' => [],
            'extras' => ['use' => 'Upload pictures, videos and files (needed to add images to pages, projects, news ...)'],
            'labels' => ['use' => 'Upload'],
            'defaults' => ['Admin' => ['use'], 'Content Editor' => ['use']],
        ],
    ];

    /** @var array<string, array{label: string, group: string, sort: int, actions: list<string>, extras: array<string, string>, labels: array<string, string>, flags: list<string>}>|null */
    private static ?array $areas = null;

    // ---- the checks ---------------------------------------------------------------------------------------------

    public static function can(?User $user, string $permission): bool
    {
        return $user !== null && ($user->hasRole(self::SUPER_ADMIN) || $user->checkPermissionTo($permission));
    }

    /** Everyone who carries the permission through a role. Super Admin is not in it: it has everything without carrying anything. */
    public static function holders(string $permission): Builder
    {
        return User::query()->whereHas('roles.permissions', fn ($q) => $q->where('name', $permission)->where('guard_name', 'web'));
    }

    public static function isBuiltIn(string $role): bool
    {
        return in_array($role, self::BUILT_IN, true);
    }

    /** A role that cannot be deleted (see KEPT). */
    public static function isKept(string $role): bool
    {
        return in_array($role, self::KEPT, true);
    }

    /**
     * The roles this person may give to others and whose people they may manage. Super Admin: every role. Everybody
     * else: not Super Admin, and only roles that carry nothing they do not carry themselves, so nobody can hand out
     * (or take over) more than they have. Flags (a person who gets leads) give no power, so they do not count.
     *
     * @return Collection<int, Role>
     */
    public static function manageableRoles(?User $actor): Collection
    {
        $roles = Role::query()->with('permissions:id,name')->orderBy('name')->get();
        if ($actor?->hasRole(self::SUPER_ADMIN)) {
            return $roles;
        }
        $mine = $actor ? $actor->getAllPermissions()->pluck('name')->flip() : collect();
        $flags = array_flip(self::flags());

        return $roles->filter(fn (Role $role) => $role->name !== self::SUPER_ADMIN
            && $role->permissions->every(fn ($p) => isset($mine[$p->name]) || isset($flags[$p->name])))->values();
    }

    // ---- the catalog --------------------------------------------------------------------------------------------

    /**
     * Every area, in the order of the menu: key => label, group, sort, actions, extras, labels, flags. Built from the
     * resources, so a new resource shows up in the Roles page by itself.
     *
     * @return array<string, array{label: string, group: string, sort: int, actions: list<string>, extras: array<string, string>, labels: array<string, string>, flags: list<string>}>
     */
    public static function areas(): array
    {
        if (self::$areas !== null) {
            return self::$areas;
        }

        $areas = [];
        foreach (app(Registry::class)->all() as $slug => $resource) {
            if ($resource->actions() === [] && $resource->abilities() === []) {
                continue; // not something a role can be given (the Roles page itself)
            }
            $areas[$slug] = [
                'label' => $resource->navLabel(), 'group' => $resource->group(), 'sort' => $resource->sort(),
                'actions' => $resource->actions(), 'extras' => $resource->abilities(), 'labels' => $resource->abilityLabels(), 'flags' => $resource->flags(),
            ];
        }
        foreach (self::OTHER as $key => $area) {
            $areas[$key] = Arr::except($area, 'defaults') + ['labels' => [], 'flags' => []];
        }

        $groups = array_flip(Registry::GROUPS);
        uasort($areas, fn ($a, $b) => [$groups[$a['group']] ?? 99, $a['sort'], $a['label']] <=> [$groups[$b['group']] ?? 99, $b['sort'], $b['label']]);

        return self::$areas = $areas;
    }

    /** Every permission name there is. @return list<string> */
    public static function names(): array
    {
        $names = [];
        foreach (self::areas() as $key => $area) {
            foreach ([...$area['actions'], ...array_keys($area['extras'])] as $ability) {
                $names[] = $key.'.'.$ability;
            }
        }

        return $names;
    }

    /** The extras that only say what a person is (they give no power). @return list<string> */
    private static function flags(): array
    {
        $names = [];
        foreach (self::areas() as $key => $area) {
            foreach ($area['flags'] as $flag) {
                $names[] = $key.'.'.$flag;
            }
        }

        return $names;
    }

    /** Only real permissions, each once, and View wherever anything else of an area is given (the rest is useless without it). @return list<string> */
    public static function normalize(array $names): array
    {
        $valid = array_flip(self::names());
        $picked = array_values(array_unique(array_filter(array_map('strval', $names), fn ($name) => isset($valid[$name]))));
        foreach ($picked as $name) {
            $view = Str::before($name, '.').'.view';
            if (isset($valid[$view])) {
                $picked[] = $view;
            }
        }
        $picked = array_values(array_unique($picked));
        sort($picked);

        return $picked;
    }

    // ---- built-in roles and their starting permissions ----------------------------------------------------------

    /**
     * What each built-in role starts with: role => permission names. Resources say it for themselves (defaultAccess).
     * Super Admin is not in it, it needs nothing.
     *
     * @return array<string, list<string>>
     */
    public static function defaults(): array
    {
        $out = [];
        foreach (app(Registry::class)->all() as $slug => $resource) {
            foreach ($resource->defaultAccess() as $role => $abilities) {
                foreach ($abilities as $ability) {
                    $out[$role][] = $slug.'.'.$ability;
                }
            }
        }
        foreach (self::OTHER as $key => $area) {
            foreach ($area['defaults'] ?? [] as $role => $abilities) {
                foreach ($abilities as $ability) {
                    $out[$role][] = $key.'.'.$ability;
                }
            }
        }

        return array_map(fn (array $names) => self::normalize($names), $out);
    }

    /** A role by name. A built-in role that did not exist yet is made with its starting permissions. */
    public static function role(string $name): Role
    {
        $role = Role::findOrCreate($name, 'web');
        if ($role->wasRecentlyCreated) {
            self::grantDefaults($role);
        }

        return $role;
    }

    /** Add the starting permissions of a built-in role to it. */
    public static function grantDefaults(Role $role): void
    {
        $names = self::defaults()[$role->name] ?? [];
        if ($names === []) {
            return;
        }
        self::createMissing($names);
        $role->permissions()->syncWithoutDetaching(self::idsOf($names));
        self::forgetCache();
    }

    /** For a database that has the built-in roles already: the ones that have no permissions yet get their starting ones. */
    public static function grantDefaultsToExistingRoles(): void
    {
        foreach (Role::query()->where('guard_name', 'web')->whereIn('name', self::BUILT_IN)->doesntHave('permissions')->get() as $role) {
            self::grantDefaults($role);
        }
    }

    /** The permissions of a role become exactly these (see normalize). */
    public static function give(Role $role, array $names): void
    {
        $names = self::normalize($names);
        self::createMissing($names);
        $role->permissions()->sync(self::idsOf($names));
        self::forgetCache();
    }

    /** @param  list<string>  $names */
    private static function createMissing(array $names): void
    {
        $have = Permission::query()->where('guard_name', 'web')->whereIn('name', $names)->pluck('name')->all();
        $missing = array_values(array_diff($names, $have));
        if ($missing) {
            $now = now();
            Permission::query()->insert(array_map(fn ($name) => ['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now], $missing));
        }
    }

    /** @param  list<string>  $names  @return list<int> */
    private static function idsOf(array $names): array
    {
        return Permission::query()->where('guard_name', 'web')->whereIn('name', $names)->pluck('id')->all();
    }

    private static function forgetCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
