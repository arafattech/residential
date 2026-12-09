<?php

namespace Tests\Feature\Admin;

use App\Admin\Access;
use App\Models\Lead;
use App\Models\User;
use App\Support\Crm;
use App\Support\LeadAssigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** The Roles page: make a role, tick what it may do, and what that means for the people who have it. */
class RolesTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (Access::BUILT_IN as $role) {
            Access::role($role);
        }
    }

    private function role(string $name): Role
    {
        return Role::findByName($name, 'web');
    }

    /** @return list<string> the permissions of a role, sorted */
    private function permissionsOf(string $name): array
    {
        return $this->role($name)->permissions()->pluck('name')->sort()->values()->all();
    }

    private function makeRole(string $name, array $permissions = []): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'web']);
        Access::give($role, $permissions);

        return $role;
    }

    private function link(string $path): string
    {
        return 'href="'.url($path).'"';
    }

    // ---- who may open it ----------------------------------------------------------------------------------------

    public function test_only_a_super_admin_opens_the_roles_page(): void
    {
        $role = $this->makeRole('Blog writer');

        foreach (['Admin', 'Content Editor', 'Sales Manager', 'Sales Agent'] as $name) {
            $this->signInAs($name); // a page they may not open sends them to the dashboard, a save or delete is refused
            $this->get('/admin/roles')->assertRedirect(route('admin.dashboard'));
            $this->get('/admin/roles/create')->assertRedirect(route('admin.dashboard'));
            $this->post('/admin/roles', ['name' => 'Sneaky', 'permissions' => ['users.view']])->assertForbidden();
            $this->get("/admin/roles/{$role->id}/edit")->assertRedirect(route('admin.dashboard'));
            $this->put("/admin/roles/{$role->id}", ['name' => 'Blog writer', 'permissions' => ['users.edit']])->assertForbidden();
            $this->delete("/admin/roles/{$role->id}")->assertForbidden();
            $this->get('/admin')->assertOk()->assertDontSee($this->link('/admin/roles'), false);
        }
        $this->assertNull(Role::where('name', 'Sneaky')->first());
        $this->assertSame([], $this->permissionsOf('Blog writer'));

        $this->signInAs('Super Admin');
        $this->get('/admin/roles')->assertOk();
        $this->get('/admin')->assertSee($this->link('/admin/roles'), false);
    }

    // ---- the list -----------------------------------------------------------------------------------------------

    public function test_the_list_shows_every_role_with_its_people_and_what_it_gets_into(): void
    {
        $this->makeRole('Blog writer', ['news-posts.view', 'news-posts.edit', 'uploads.use']);
        $this->signInAs('Super Admin');
        $this->makeUser('Sales Agent');
        $this->makeUser('Sales Agent');
        $news = e(Access::areas()['news-posts']['label']);

        $this->get('/admin/roles')->assertOk()
            ->assertSee('Roles')
            ->assertSeeInOrder(['Super Admin', 'Admin', 'Content Editor', 'Sales Manager', 'Sales Agent', 'Blog writer'])
            ->assertSee('<span class="badge">Built-in</span>', false)
            ->assertSee('<span class="badge badge-success">Everything</span>', false)
            ->assertSee('<span title="'.$news.', Pictures and files">'.$news.', Pictures and files</span>', false)
            ->assertSee('title="Permissions this role has, of all there are">3 of '.count(Access::names()).'</span>', false) // how much each role gets
            ->assertSee('title="Permissions this role has, of all there are">'.count(Access::defaults()['Sales Agent']).' of '.count(Access::names()).'</span>', false)
            ->assertSee('New role');
        // "People" counts the accounts that have the role
        $this->assertSame(2, Role::withCount('users')->firstWhere('name', 'Sales Agent')->users_count);
        $this->assertSame(0, Role::withCount('users')->firstWhere('name', 'Blog writer')->users_count);
    }

    public function test_a_role_without_permissions_says_so_in_the_list(): void
    {
        $this->makeRole('Visitor');
        $this->signInAs('Super Admin');

        $this->get('/admin/roles')->assertSee('Nothing yet');
    }

    public function test_the_list_is_searched_by_name(): void
    {
        $this->makeRole('Blog writer');
        $this->signInAs('Super Admin');

        // the search narrows the list (the overview under it always shows every role)
        $this->get('/admin/roles?search=writer')->assertSee('<strong>Blog writer</strong>', false)->assertDontSee('<strong>Sales Manager</strong>', false);
    }

    // ---- create -------------------------------------------------------------------------------------------------

    public function test_the_create_page_shows_a_box_for_everything_a_role_can_be_given(): void
    {
        $this->signInAs('Super Admin');

        $page = $this->get('/admin/roles/create')->assertOk()
            ->assertSee('New role')
            ->assertSee('What people with this role may do')
            ->assertSee('data-perms', false)
            ->assertDontSee('value="roles.view"', false) // a role is not something a role can be given
            ->assertDontSee('value="roles.edit"', false)
            ->assertDontSee('Built-in');
        foreach (Access::names() as $name) {
            $page->assertSee('name="permissions[]" value="'.$name.'"', false);
        }
        foreach (Access::areas() as $area) {
            $page->assertSee($area['label']);
        }
        // the lead boxes that only say what a person is are marked, so "All" leaves them alone
        $page->assertSee('value="leads.receive" data-perm="receive" data-perm-flag', false)
            ->assertSee('value="leads.auto" data-perm="auto" data-perm-flag', false)
            ->assertDontSee('value="leads.view-all" data-perm="view-all" data-perm-flag', false);
    }

    public function test_a_role_is_made_with_the_ticked_permissions(): void
    {
        $this->signInAs('Super Admin');

        $this->post('/admin/roles', ['name' => 'Blog writer', 'permissions' => ['news-posts.edit', 'uploads.use']])
            ->assertRedirect('/admin/roles')->assertSessionHasNoErrors();

        $this->assertSame('web', $this->role('Blog writer')->guard_name);
        // View came along with Edit: an area does nothing without it
        $this->assertSame(['news-posts.edit', 'news-posts.view', 'uploads.use'], $this->permissionsOf('Blog writer'));
        $this->get('/admin/roles')->assertSee('Role created.');
    }

    public function test_a_role_can_be_saved_with_nothing_ticked(): void
    {
        $this->signInAs('Super Admin');

        $this->post('/admin/roles', ['name' => 'Visitor'])->assertRedirect('/admin/roles')->assertSessionHasNoErrors();

        $this->assertSame([], $this->permissionsOf('Visitor'));
    }

    public function test_a_role_needs_a_name_nobody_else_has_and_only_real_permissions(): void
    {
        $this->signInAs('Super Admin');
        $before = Role::count();

        $this->from('/admin/roles/create')->post('/admin/roles', ['name' => '', 'permissions' => []])
            ->assertRedirect('/admin/roles/create')->assertSessionHasErrors('name');
        $this->post('/admin/roles', ['name' => 'Admin', 'permissions' => []])->assertSessionHasErrors('name');
        $this->post('/admin/roles', ['name' => str_repeat('x', 61), 'permissions' => []])->assertSessionHasErrors('name');
        $this->post('/admin/roles', ['name' => 'Fly', 'permissions' => ['pages.fly']])->assertSessionHasErrors('permissions.0');
        $this->post('/admin/roles', ['name' => 'Sneaky', 'permissions' => ['roles.edit']])->assertSessionHasErrors('permissions.0'); // not even by a crafted request

        $this->assertSame($before, Role::count());
    }

    // ---- edit ---------------------------------------------------------------------------------------------------

    public function test_the_edit_page_ticks_what_the_role_has(): void
    {
        $role = $this->makeRole('Blog writer', ['news-posts.view', 'news-posts.edit']);
        $this->signInAs('Super Admin');

        $this->get("/admin/roles/{$role->id}/edit")->assertOk()
            ->assertSee('Edit role')
            ->assertSee('value="Blog writer"', false)
            ->assertSee('value="news-posts.edit" data-perm="edit" checked', false)
            ->assertSee('value="news-posts.view" data-perm="view" checked', false)
            ->assertDontSee('value="news-posts.delete" data-perm="delete" checked', false)
            ->assertDontSee('value="projects.view" data-perm="view" checked', false)
            ->assertSee('Nobody has this role yet');
    }

    public function test_saving_a_role_replaces_its_name_and_its_permissions(): void
    {
        $role = $this->makeRole('Blog writer', ['news-posts.view', 'news-posts.edit']);
        $this->signInAs('Super Admin');

        $this->put("/admin/roles/{$role->id}", ['name' => 'Writers', 'permissions' => ['pages.view', 'projects.create']])
            ->assertRedirect('/admin/roles')->assertSessionHasNoErrors();

        $this->assertSame('Writers', $role->fresh()->name);
        $this->assertSame(['pages.view', 'projects.create', 'projects.view'], $this->permissionsOf('Writers'));
        $this->get('/admin/roles')->assertSee('Role saved.');

        // everything unticked: the role keeps nothing
        $this->put("/admin/roles/{$role->id}", ['name' => 'Writers'])->assertSessionHasNoErrors();
        $this->assertSame([], $this->permissionsOf('Writers'));
    }

    public function test_a_role_may_keep_its_own_name_when_saved(): void
    {
        $role = $this->makeRole('Blog writer');
        $this->signInAs('Super Admin');

        $this->put("/admin/roles/{$role->id}", ['name' => 'Blog writer', 'permissions' => ['pages.view']])->assertSessionHasNoErrors();
        $this->put("/admin/roles/{$role->id}", ['name' => 'Sales Agent'])->assertSessionHasErrors('name'); // somebody else's is not
    }

    // ---- built-in roles -----------------------------------------------------------------------------------------

    public function test_a_built_in_role_keeps_its_name_but_what_it_may_do_can_change(): void
    {
        $role = $this->role('Sales Agent');
        $this->signInAs('Super Admin');

        $this->get("/admin/roles/{$role->id}/edit")->assertOk()
            ->assertSee('"Sales Agent" is a built-in role: its name stays')
            ->assertDontSee('name="name"', false)
            ->assertSee('value="leads.auto" data-perm="auto" data-perm-flag checked', false);

        $this->put("/admin/roles/{$role->id}", ['name' => 'Renamed', 'permissions' => ['leads.view', 'pages.view']])->assertSessionHasNoErrors();

        $this->assertSame('Sales Agent', $role->fresh()->name); // a crafted name is ignored
        $this->assertSame(['leads.view', 'pages.view'], $this->permissionsOf('Sales Agent'));
    }

    public function test_the_super_admin_role_cannot_be_edited_or_deleted(): void
    {
        $role = $this->role('Super Admin');
        $this->signInAs('Super Admin');

        $this->get("/admin/roles/{$role->id}/edit")->assertRedirect(route('admin.dashboard'));
        $this->put("/admin/roles/{$role->id}", ['name' => 'Super Admin', 'permissions' => ['pages.view']])->assertForbidden();
        $this->delete("/admin/roles/{$role->id}")->assertForbidden();
        $this->assertSame([], $this->permissionsOf('Super Admin')); // it does everything without carrying anything
    }

    // ---- delete -------------------------------------------------------------------------------------------------

    public function test_a_role_nobody_has_is_deleted(): void
    {
        $role = $this->makeRole('Visitor', ['pages.view']);
        $this->signInAs('Super Admin');

        $this->get("/admin/roles/{$role->id}/edit")->assertSee('data-confirm-title="Delete role?"', false);
        $this->delete("/admin/roles/{$role->id}")->assertRedirect('/admin/roles');

        $this->assertNull(Role::where('name', 'Visitor')->first());
        $this->assertDatabaseMissing('role_has_permissions', ['role_id' => $role->id]);
        $this->get('/admin/roles')->assertSee('Role deleted.');
    }

    public function test_a_role_that_people_still_have_is_not_deleted(): void
    {
        $role = $this->makeRole('Visitor');
        $user = $this->makeUser('Visitor');
        $this->signInAs('Super Admin');

        $this->get("/admin/roles/{$role->id}/edit")->assertDontSee('data-confirm-title="Delete role?"', false)->assertSee('1 person has this role');
        $this->delete("/admin/roles/{$role->id}")->assertForbidden();
        $this->assertNotNull(Role::where('name', 'Visitor')->first());

        $user->removeRole('Visitor');
        $this->delete("/admin/roles/{$role->id}")->assertRedirect('/admin/roles');
    }

    public function test_super_admin_and_admin_are_never_deleted_not_even_when_nobody_has_admin(): void
    {
        $this->signInAs('Super Admin');

        foreach (Access::KEPT as $name) {
            $id = $this->role($name)->id;
            $this->get("/admin/roles/{$id}/edit")->assertDontSee('data-confirm-title="Delete role?"', false);
            $this->delete("/admin/roles/{$id}")->assertForbidden();
            $this->assertNotNull(Role::where('name', $name)->first());
        }
        $this->post('/admin/roles/bulk-delete', ['ids' => [$this->role('Admin')->id]])->assertForbidden();
        $this->get('/admin/roles/'.$this->role('Admin')->id.'/edit')->assertSee('built-in role that stays');
    }

    public function test_the_other_built_in_roles_can_be_deleted_when_nobody_has_them(): void
    {
        $this->signInAs('Super Admin');

        foreach (['Sales Manager', 'Content Editor'] as $name) {
            $id = $this->role($name)->id;
            $this->get("/admin/roles/{$id}/edit")->assertOk()->assertSee('data-confirm-title="Delete role?"', false)->assertSee('Nobody has it, so it can be deleted');
            $this->delete("/admin/roles/{$id}")->assertRedirect('/admin/roles');
            $this->assertNull(Role::where('name', $name)->first());
            $this->assertDatabaseMissing('role_has_permissions', ['role_id' => $id]);
        }
        $this->get('/admin/roles')->assertSee('Role deleted.')->assertDontSee('Content Editor');

        // one that people have is refused, with the reason on its page
        $agent = $this->role('Sales Agent');
        $this->makeUser('Sales Agent');
        $this->makeUser('Sales Agent');
        $this->get("/admin/roles/{$agent->id}/edit")->assertDontSee('data-confirm-title="Delete role?"', false)->assertSee('2 people have it: give them another role');
        $this->delete("/admin/roles/{$agent->id}")->assertForbidden();
        $this->assertNotNull(Role::where('name', 'Sales Agent')->first());
    }

    public function test_a_deleted_built_in_role_comes_back_with_its_starting_permissions_when_it_is_needed_again(): void
    {
        $this->signInAs('Super Admin');
        $this->delete('/admin/roles/'.$this->role('Sales Manager')->id)->assertRedirect('/admin/roles');
        $this->assertNull(Role::where('name', 'Sales Manager')->first());

        $manager = $this->makeUser('Sales Manager'); // what a seeder or a test does

        $this->assertSame(Access::defaults()['Sales Manager'], $this->permissionsOf('Sales Manager'));
        $this->assertTrue(Access::can($manager, 'leads.view-all'));
    }

    // ---- who can do what ----------------------------------------------------------------------------------------

    public function test_the_list_shows_who_can_do_what_in_every_area(): void
    {
        $this->makeRole('Blog writer', ['news-posts.view', 'news-posts.edit', 'leads.view', 'leads.receive']);
        $this->signInAs('Super Admin');

        $page = $this->get('/admin/roles')->assertOk()
            ->assertSee('Who can do what')
            ->assertSee('<th>Blog writer</th>', false)
            ->assertSee('<th>Sales Agent</th>', false)
            ->assertDontSee('<th>Super Admin</th>', false) // it may do everything, so it has no column
            ->assertSee('Super Admin can do everything.');
        foreach (Access::areas() as $area) {
            $page->assertSee('<th scope="row">'.e($area['label']).'</th>', false); // a row for every area
        }
        // a role gets a lit letter for what it may do, a grey one for what it may not, and the extras as tags
        $page->assertSee('<span class="pm on" title="View">V</span>', false)
            ->assertSee('<span class="pm off" title="Create">C</span>', false)
            ->assertSee('<span class="pm none"></span>', false) // an area without Create keeps the place free
            ->assertSee('Gets leads</span>', false)
            ->assertSee('All leads</span>', false) // Admin
            ->assertSee('Auto leads</span>', false) // Sales Agent
            ->assertSee('Site numbers</span>', false)
            ->assertSee('Upload</span>', false);
        // the screen reader text says in words what the letters say
        $page->assertSee('<span class="visually-hidden">View, Edit</span>', false);
    }

    public function test_the_overview_follows_a_change_of_a_role(): void
    {
        $role = $this->makeRole('Blog writer');
        $this->signInAs('Super Admin');
        $this->get('/admin/roles')->assertDontSee('<span class="visually-hidden">View, Delete</span>', false); // nobody has exactly this

        Access::give($role, ['projects.delete']); // View comes with it

        $this->get('/admin/roles')->assertSee('<span class="visually-hidden">View, Delete</span>', false);
    }

    // ---- what it means for people -------------------------------------------------------------------------------

    public function test_a_role_opens_exactly_what_it_ticks_and_a_change_applies_at_once(): void
    {
        $role = $this->makeRole('Blog writer', ['news-posts.view', 'news-posts.edit']);
        $writer = $this->signInAs('Blog writer');

        $this->get('/admin/news-posts')->assertOk();
        $this->get('/admin/news-posts/create')->assertRedirect(route('admin.dashboard')); // no Create
        $this->get('/admin/projects')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/users')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee($this->link('/admin/news-posts'), false)->assertDontSee($this->link('/admin/projects'), false);

        Access::give($role, ['news-posts.view', 'news-posts.create', 'projects.view']);
        $this->actingAs($writer->fresh());

        $this->get('/admin/news-posts/create')->assertOk();
        $this->get('/admin/projects')->assertOk();
        $this->get('/admin')->assertSee($this->link('/admin/projects'), false);
    }

    public function test_the_pieces_that_are_not_resources_follow_their_permissions_too(): void
    {
        $this->makeRole('Settings keeper', ['site-settings.view']);
        $this->makeRole('Settings editor', ['site-settings.edit', 'uploads.use']);
        $this->signInAs('Settings keeper');
        $this->get('/admin/site-settings')->assertOk();
        $this->put('/admin/site-settings', [])->assertForbidden();
        $this->postJson('/admin/uploads', [])->assertForbidden(); // no "Pictures and files"

        $this->signInAs('Settings editor'); // Edit brought View along
        $this->get('/admin/site-settings')->assertOk();
        $this->postJson('/admin/uploads', [])->assertUnprocessable(); // allowed in, but nothing was sent
        $this->assertSame(['site-settings.edit', 'site-settings.view', 'uploads.use'], $this->permissionsOf('Settings editor'));
    }

    public function test_the_people_who_get_leads_are_the_ones_whose_role_says_so(): void
    {
        $this->makeRole('Closer', ['leads.view', 'leads.receive']);
        $this->makeRole('Greeter', ['leads.view', 'leads.receive', 'leads.auto']);
        $closer = $this->makeUser('Closer', ['name' => 'Cora Closer']);
        $greeter = $this->makeUser('Greeter', ['name' => 'Gus Greeter']);
        $this->makeUser('Content Editor', ['name' => 'Eli Editor']);
        $this->makeUser('Super Admin', ['name' => 'Sue Super']);

        // listed under "Assign to": the ones who can be given a lead (not Super Admin, not an editor)
        $this->assertSame(['Cora Closer', 'Gus Greeter'], array_values(Crm::agents()));
        // new website leads go round the ones who get them by themselves
        $lead = Lead::create(['type' => 'client', 'name' => 'New Lead', 'phone' => '01700000000']);
        LeadAssigner::autoAssign($lead);
        $this->assertSame($greeter->id, $lead->fresh()->assigned_to);
        $this->assertNotSame($closer->id, $lead->fresh()->assigned_to);
    }

    // ---- nobody hands out more than they have -------------------------------------------------------------------

    public function test_a_person_cannot_give_a_role_that_carries_more_than_they_have(): void
    {
        // a Super Admin takes "delete news" away from Admin; a role with it is out of Admin's reach
        Access::give($this->role('Admin'), array_values(array_diff(Access::defaults()['Admin'], ['news-posts.delete'])));
        $this->makeRole('News cleaner', ['news-posts.delete']);
        $this->makeRole('Page helper', ['pages.view']);
        $outOfReach = $this->makeUser('News cleaner', ['name' => 'Out Of Reach']);
        $this->signInAs('Admin');

        $this->get('/admin/users/create')->assertOk()->assertSee('Page helper')->assertDontSee('News cleaner')->assertDontSee('Super Admin');
        $this->post('/admin/users', ['name' => 'Nadia', 'email' => 'nadia@example.com', 'password' => 'secret-pass', 'roles' => [$this->role('News cleaner')->id]])
            ->assertSessionHasErrors('roles.0');
        $this->assertNull(User::firstWhere('email', 'nadia@example.com'));

        // and somebody who has such a role is not theirs to see, change or delete
        $this->get('/admin/users')->assertOk()->assertDontSee('Out Of Reach');
        $this->get("/admin/users/{$outOfReach->id}/edit")->assertNotFound();
        $this->delete("/admin/users/{$outOfReach->id}")->assertNotFound();

        // a Super Admin sees and gives all of them
        $this->signInAs('Super Admin');
        $this->get('/admin/users')->assertSee('Out Of Reach');
        $this->get('/admin/users/create')->assertSee('News cleaner')->assertSee('Page helper');
    }

    public function test_the_lead_boxes_that_give_no_power_do_not_keep_a_role_from_being_handed_out(): void
    {
        // Sales Agent carries leads.receive and leads.auto, which Admin does not: they only say who gets leads
        $this->signInAs('Admin');

        $this->get('/admin/users/create')->assertOk()->assertSee('Sales Agent')->assertSee('Sales Manager');
    }
}
