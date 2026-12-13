<?php

namespace Tests\Feature\Admin;

use App\Admin\Access;
use App\Admin\Registry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** Who may do what: the permission names, the starting permissions of the built-in roles, and the checks. */
class AccessTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    /** @return list<string> */
    private function permissionsOf(string $role): array
    {
        return Role::findByName($role, 'web')->permissions()->pluck('name')->sort()->values()->all();
    }

    // ---- the catalog --------------------------------------------------------------------------------------------

    public function test_every_resource_has_a_row_in_the_grid_and_the_roles_page_has_none(): void
    {
        $areas = Access::areas();

        foreach (app(Registry::class)->all() as $slug => $resource) {
            if ($slug === 'roles') {
                $this->assertArrayNotHasKey('roles', $areas); // a role is not something a role can be given
            } else {
                $this->assertArrayHasKey($slug, $areas);
                $this->assertSame($resource->actions(), $areas[$slug]['actions']);
            }
        }
        foreach (['dashboard', 'site-settings', 'uploads'] as $other) {
            $this->assertArrayHasKey($other, $areas); // parts of the admin that are not resources
        }
        $this->assertSame(['CRM', 'Website', 'Careers', 'System'], array_values(array_unique(array_column($areas, 'group'))));
    }

    public function test_the_permission_names_are_area_dot_ability_and_none_is_twice_in_the_list(): void
    {
        $names = Access::names();

        $this->assertSame($names, array_values(array_unique($names)));
        $this->assertContains('pages.edit', $names);
        $this->assertContains('leads.view-all', $names);
        $this->assertContains('site-settings.edit', $names);
        $this->assertContains('uploads.use', $names);
        $this->assertContains('pages.create', $names); // ordinary pages are made in the admin, and only those can be deleted
        $this->assertContains('pages.delete', $names);
        $this->assertNotContains('customers.create', $names);
        foreach ($names as $name) {
            $this->assertMatchesRegularExpression('/^[a-z-]+\.[a-z-]+$/', $name);
        }
    }

    public function test_normalize_keeps_real_permissions_once_and_adds_view_where_something_else_is_given(): void
    {
        $this->assertSame(
            ['news-posts.edit', 'news-posts.view', 'uploads.use'],
            Access::normalize(['uploads.use', 'news-posts.edit', 'news-posts.edit', 'nope.edit', 'roles.view', 'news-posts.fly', '']),
        );
        $this->assertSame([], Access::normalize([]));
        $this->assertSame(['leads.receive', 'leads.view'], Access::normalize(['leads.receive'])); // somebody who gets leads has to open them
        $this->assertSame(['dashboard.overview'], Access::normalize(['dashboard.overview'])); // no View in that area: nothing to add
        $this->assertSame(['pages.view'], Access::normalize(['pages.view']));
    }

    // ---- the checks ---------------------------------------------------------------------------------------------

    public function test_super_admin_may_do_everything_without_carrying_anything_and_a_guest_nothing(): void
    {
        $boss = $this->makeUser('Super Admin');

        foreach (Access::names() as $name) {
            $this->assertTrue(Access::can($boss, $name), $name);
        }
        $this->assertSame([], $this->permissionsOf('Super Admin'));
        $this->assertFalse(Access::can(null, 'pages.view'));
        $this->assertSame([], Access::holders('pages.view')->pluck('id')->all()); // and it is not counted among the people who carry one
    }

    public function test_a_permission_nobody_has_is_a_no_not_an_error(): void
    {
        $agent = $this->makeUser('Sales Agent');

        $this->assertFalse(Access::can($agent, 'nothing.like-this'));
        $this->assertFalse(Access::can($agent, 'pages.view')); // exists, but not theirs
        $this->assertTrue(Access::can($agent, 'leads.view'));
    }

    public function test_a_person_with_two_roles_may_do_what_either_allows(): void
    {
        $person = $this->makeUser('Sales Agent');
        $person->assignRole(Access::role('Content Editor'));

        $this->assertTrue(Access::can($person, 'leads.edit'));
        $this->assertTrue(Access::can($person, 'pages.edit'));
        $this->assertFalse(Access::can($person, 'users.view'));
    }

    // ---- the built-in roles -------------------------------------------------------------------------------------

    /** What each role could do before roles were editable: the same now, until somebody changes a role. */
    public static function startingPoints(): array
    {
        return [
            'Admin' => ['Admin',
                ['users.create', 'users.delete', 'leads.view-all', 'leads.delete', 'customers.delete', 'site-settings.edit', 'dashboard.overview', 'uploads.use', 'activity-logs.view', 'forms.delete', 'pages.edit', 'menu-items.create'],
                ['leads.receive', 'leads.auto', 'roles.view'],
            ],
            'Content Editor' => ['Content Editor',
                ['pages.edit', 'news-posts.delete', 'projects.create', 'uploads.use', 'forms.edit', 'job-applications.view', 'media-assets.view', 'menu-items.edit'],
                ['users.view', 'activity-logs.view', 'leads.view', 'customers.view', 'site-settings.view', 'dashboard.overview'],
            ],
            'Sales Manager' => ['Sales Manager',
                ['leads.view', 'leads.create', 'leads.edit', 'leads.view-all', 'leads.receive', 'customers.view', 'customers.edit', 'forms.view', 'forms.delete', 'job-applications.view'],
                ['leads.delete', 'leads.auto', 'customers.delete', 'uploads.use', 'pages.view', 'projects.view', 'users.view', 'site-settings.view', 'dashboard.overview'],
            ],
            'Sales Agent' => ['Sales Agent',
                ['leads.view', 'leads.create', 'leads.edit', 'leads.receive', 'leads.auto', 'customers.view', 'customers.edit'],
                ['leads.view-all', 'leads.delete', 'customers.delete', 'forms.view', 'job-applications.view', 'uploads.use', 'projects.view', 'users.view'],
            ],
        ];
    }

    #[DataProvider('startingPoints')]
    public function test_a_built_in_role_starts_with_what_it_always_could_do(string $role, array $can, array $cannot): void
    {
        $person = $this->makeUser($role);

        foreach ($can as $permission) {
            $this->assertTrue(Access::can($person, $permission), "$role should have $permission");
        }
        foreach ($cannot as $permission) {
            $this->assertFalse(Access::can($person, $permission), "$role should not have $permission");
        }
    }

    public function test_a_built_in_role_is_made_with_its_permissions_once_and_a_changed_role_stays_changed(): void
    {
        $agent = Access::role('Sales Agent');
        $this->assertSame(Access::defaults()['Sales Agent'], $this->permissionsOf('Sales Agent'));

        Access::give($agent, ['pages.view']); // a Super Admin changed it
        Access::role('Sales Agent');
        $this->assertSame(['pages.view'], $this->permissionsOf('Sales Agent'));

        Access::role('Blog writer'); // not a built-in one: it starts with nothing
        $this->assertSame([], $this->permissionsOf('Blog writer'));
    }

    public function test_the_migration_gives_built_in_roles_without_permissions_their_starting_ones_and_leaves_the_rest(): void
    {
        // a database from before the permissions: the roles are there, empty
        foreach (['Super Admin', 'Admin', 'Sales Agent', 'Blog writer'] as $name) {
            Role::create(['name' => $name, 'guard_name' => 'web']);
        }
        Access::give(Role::findByName('Admin', 'web'), ['pages.view']); // this one was set up already

        Access::grantDefaultsToExistingRoles();
        Access::grantDefaultsToExistingRoles(); // and a second run changes nothing

        $this->assertSame(Access::defaults()['Sales Agent'], $this->permissionsOf('Sales Agent'));
        $this->assertSame(['pages.view'], $this->permissionsOf('Admin'));
        $this->assertSame([], $this->permissionsOf('Blog writer'));
        $this->assertSame([], $this->permissionsOf('Super Admin'));
    }

    public function test_the_seeder_makes_the_built_in_roles_with_their_permissions(): void
    {
        $this->seedAdmin();

        foreach (Access::BUILT_IN as $role) {
            $this->assertSame(Access::defaults()[$role] ?? [], $this->permissionsOf($role), $role);
        }
        $this->seedAdmin(); // seeding again leaves them as they are
        $this->assertSame(Access::defaults()['Admin'], $this->permissionsOf('Admin'));
    }

    // ---- roles a person may give --------------------------------------------------------------------------------

    private function makeRole(string $name, array $permissions): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'web']);
        Access::give($role, $permissions);

        return $role;
    }

    public function test_a_super_admin_manages_every_role_and_an_admin_every_role_but_super_admin(): void
    {
        foreach (Access::BUILT_IN as $name) {
            Access::role($name);
        }
        $this->makeRole('Blog writer', ['news-posts.edit']);
        $admin = $this->makeUser('Admin');
        $boss = $this->makeUser('Super Admin');

        $this->assertEqualsCanonicalizing(Role::pluck('name')->all(), Access::manageableRoles($boss)->pluck('name')->all());
        $this->assertEqualsCanonicalizing(
            ['Admin', 'Content Editor', 'Sales Manager', 'Sales Agent', 'Blog writer'],
            Access::manageableRoles($admin)->pluck('name')->all(),
        );
    }

    public function test_a_role_with_more_than_the_person_has_is_not_theirs_to_give(): void
    {
        $this->makeRole('Blog writer', ['news-posts.view', 'news-posts.edit']);
        $this->makeRole('Deleter', ['leads.view', 'leads.delete']);
        $this->makeRole('Closer', ['leads.view', 'leads.receive', 'leads.auto']); // two boxes that say who gets leads, no power
        $this->makeRole('Reader', ['news-posts.view']);
        $this->makeRole('Helper', ['news-posts.view', 'leads.view']);
        $helper = $this->makeUser('Helper');

        $names = Access::manageableRoles($helper)->pluck('name')->all();

        $this->assertEqualsCanonicalizing(['Helper', 'Reader', 'Closer'], $names);
    }

    public function test_what_a_person_with_two_roles_may_give_is_what_both_together_allow(): void
    {
        $this->makeRole('Blog writer', ['news-posts.view', 'news-posts.edit']);
        $this->makeRole('Reader', ['news-posts.view']);
        $this->makeRole('Leads reader', ['leads.view']);
        $person = $this->makeUser('Reader');
        $this->assertNotContains('Blog writer', Access::manageableRoles($person)->pluck('name')->all());

        $person->assignRole('Blog writer');

        $this->assertEqualsCanonicalizing(['Blog writer', 'Reader'], Access::manageableRoles($person->fresh())->pluck('name')->all());
    }
}
