<?php

namespace Tests\Feature\Admin;

use App\Admin\Access;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\Concerns\AdminTesting;
use Tests\TestCase;

/** The people who can sign in (old Filament resource UserResource): passwords, roles and who may see whom. */
class UsersTest extends TestCase
{
    use AdminTesting;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['Super Admin', 'Admin', 'Sales Manager', 'Sales Agent', 'Content Editor'] as $role) {
            Access::role($role); // a built-in role with the permissions it starts with
        }
    }

    private function roleId(string $name): int
    {
        return Role::findByName($name, 'web')->id;
    }

    /** What the browser posts for a new user. */
    private function form(array $attributes = []): array
    {
        return $attributes + [
            'name' => 'Nadia Rahman', 'email' => 'nadia@example.com', 'password' => 'secret-pass', 'roles' => [$this->roleId('Content Editor')],
        ];
    }

    // ---- list ---------------------------------------------------------------------------------------------------

    public function test_the_list_shows_name_email_and_one_badge_per_role(): void
    {
        $this->signInAs('Super Admin');
        $user = $this->makeUser('Sales Manager', ['name' => 'Karim Hossain', 'email' => 'karim@example.com']);
        $user->assignRole('Content Editor');

        $this->get('/admin/users')
            ->assertOk()
            ->assertSee('Users')
            ->assertSee('Karim Hossain')->assertSee('karim@example.com')
            ->assertSee('<span class="badge">Content Editor</span>', false)
            ->assertSee('<span class="badge">Sales Manager</span>', false)
            ->assertSee('New user')
            ->assertSee('Email address')
            ->assertSee('data-col="created_at"', false) // the dates can be switched on in the columns menu
            ->assertSee('data-col="updated_at"', false);
    }

    public function test_the_list_is_searched_by_name_and_email_and_starts_with_the_oldest_user(): void
    {
        $this->signInAs('Super Admin', ['name' => 'Zed Root', 'email' => 'zed@example.com']);
        $this->makeUser('Admin', ['name' => 'Alpha Person', 'email' => 'alpha@example.com']);
        $this->makeUser('Admin', ['name' => 'Beta Person', 'email' => 'beta@corp.example']);

        $this->get('/admin/users?search=Beta')->assertSee('Beta Person')->assertDontSee('Alpha Person');
        $this->get('/admin/users?search=alpha@')->assertSee('Alpha Person')->assertDontSee('Beta Person');
        $this->get('/admin/users')->assertSeeInOrder(['Zed Root', 'Alpha Person', 'Beta Person']);
    }

    // ---- create / update / delete ---------------------------------------------------------------------------------

    public function test_a_user_is_created_with_a_hashed_password_and_the_picked_roles(): void
    {
        $this->signInAs('Admin');

        $this->post('/admin/users', $this->form(['roles' => [$this->roleId('Sales Agent'), $this->roleId('Sales Manager')]]))
            ->assertRedirect('/admin/users');

        $user = User::firstWhere('email', 'nadia@example.com');
        $this->assertSame('Nadia Rahman', $user->name);
        $this->assertNotSame('secret-pass', $user->password); // never stored as typed
        $this->assertTrue(Hash::check('secret-pass', $user->password));
        $this->assertEqualsCanonicalizing(['Sales Agent', 'Sales Manager'], $user->getRoleNames()->all());
        $this->get('/admin/users')->assertSee('User created.');
    }

    public function test_the_create_page_asks_for_a_password_and_the_edit_page_does_not(): void
    {
        $this->signInAs('Admin');
        $user = $this->makeUser('Sales Agent');

        $this->get('/admin/users/create')->assertOk()
            ->assertSee('Password<span class="req" title="Required">*</span>', false)
            ->assertSee('On edit, leave empty to keep the current password.')
            ->assertSee('Roles');
        $this->get("/admin/users/{$user->id}/edit")->assertOk()
            ->assertDontSee('Password<span class="req"', false)
            ->assertSee('On edit, leave empty to keep the current password.')
            ->assertSee('Edit user');
    }

    public function test_the_password_is_required_to_create_a_user_but_not_to_edit_one(): void
    {
        $this->signInAs('Admin');
        $user = $this->makeUser('Sales Agent', ['name' => 'Old Name']);
        $oldHash = $user->password;

        $this->from('/admin/users/create')->post('/admin/users', $this->form(['password' => '']))
            ->assertRedirect('/admin/users/create')->assertSessionHasErrors('password');
        $this->assertNull(User::firstWhere('email', 'nadia@example.com'));

        // edit: an empty password keeps the current one
        $this->put("/admin/users/{$user->id}", ['name' => 'New Name', 'email' => $user->email, 'password' => '', 'roles' => [$this->roleId('Sales Agent')]])
            ->assertRedirect('/admin/users')->assertSessionHasNoErrors();
        $this->assertSame('New Name', $user->fresh()->name);
        $this->assertSame($oldHash, $user->fresh()->password);

        // edit: a typed password replaces it
        $this->put("/admin/users/{$user->id}", ['name' => 'New Name', 'email' => $user->email, 'password' => 'a-brand-new-one', 'roles' => [$this->roleId('Sales Agent')]])
            ->assertSessionHasNoErrors();
        $this->assertNotSame($oldHash, $user->fresh()->password);
        $this->assertTrue(Hash::check('a-brand-new-one', $user->fresh()->password));
        $this->get('/admin/users')->assertSee('User saved.');
    }

    public function test_the_edit_page_shows_the_roles_of_the_user_and_never_the_password_hash(): void
    {
        $this->signInAs('Admin');
        $user = $this->makeUser('Sales Agent', ['name' => 'Rina']);
        $user->assignRole('Content Editor');

        $page = $this->get("/admin/users/{$user->id}/edit")->assertOk();
        $page->assertSee('value="Rina"', false);
        $page->assertSee('value="'.$this->roleId('Sales Agent').'" checked', false);
        $page->assertSee('value="'.$this->roleId('Content Editor').'" checked', false);
        $page->assertDontSee('value="'.$this->roleId('Admin').'" checked', false);
        $this->assertStringNotContainsString($user->password, $page->getContent());
    }

    public function test_the_picked_roles_replace_the_old_ones(): void
    {
        $this->signInAs('Admin');
        $user = $this->makeUser('Sales Agent');
        $user->assignRole('Content Editor');

        $this->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => $user->email, 'roles' => [$this->roleId('Content Editor'), $this->roleId('Sales Manager')]])
            ->assertSessionHasNoErrors();

        $user = User::find($user->id);
        $this->assertEqualsCanonicalizing(['Content Editor', 'Sales Manager'], $user->getRoleNames()->all());
        $this->assertTrue($user->hasRole('Sales Manager')); // the permission cache was flushed
        $this->assertFalse($user->hasRole('Sales Agent'));
    }

    public function test_the_fields_are_validated(): void
    {
        $this->signInAs('Admin');
        $other = $this->makeUser('Sales Agent', ['email' => 'taken@example.com']);

        $this->post('/admin/users', [])->assertSessionHasErrors(['name', 'email', 'password', 'roles']);
        $this->post('/admin/users', $this->form(['email' => 'not-an-email']))->assertSessionHasErrors('email');
        $this->post('/admin/users', $this->form(['email' => 'taken@example.com']))->assertSessionHasErrors('email');
        $this->post('/admin/users', $this->form(['name' => str_repeat('x', 121)]))->assertSessionHasErrors('name');
        $this->post('/admin/users', $this->form(['roles' => []]))->assertSessionHasErrors('roles');
        $this->post('/admin/users', $this->form(['roles' => [9999]]))->assertSessionHasErrors('roles.0');
        $this->assertSame(2, User::count()); // the signed in admin and $other

        // a user may keep their own address
        $this->put("/admin/users/{$other->id}", ['name' => 'Same Email', 'email' => 'taken@example.com', 'roles' => [$this->roleId('Sales Agent')]])->assertSessionHasNoErrors();
        $this->assertSame('Same Email', $other->fresh()->name);
        $this->put("/admin/users/{$other->id}", ['name' => 'X', 'email' => auth()->user()->email, 'roles' => [$this->roleId('Sales Agent')]])->assertSessionHasErrors('email');
    }

    public function test_a_user_is_deleted_one_by_one_and_in_bulk_with_their_roles(): void
    {
        $this->signInAs('Admin');
        $a = $this->makeUser('Sales Agent');
        $b = $this->makeUser('Sales Agent');
        $c = $this->makeUser('Sales Manager');

        $this->get("/admin/users/{$a->id}/edit")->assertSee('data-confirm-title="Delete user?"', false);
        $this->delete("/admin/users/{$a->id}")->assertRedirect('/admin/users');
        $this->assertNull(User::find($a->id));
        $this->assertDatabaseMissing('model_has_roles', ['model_id' => $a->id, 'model_type' => User::class]);
        $this->get('/admin/users')->assertSee('User deleted.');

        $this->post('/admin/users/bulk-delete', ['ids' => [$b->id, $c->id]])->assertRedirect('/admin/users');
        $this->assertNull(User::find($b->id));
        $this->assertNull(User::find($c->id));
        $this->get('/admin/users')->assertSee('2 users deleted.');
    }

    // ---- Super Admin: seen and given only by a Super Admin ----------------------------------------------------------

    public function test_super_admin_accounts_are_hidden_from_everyone_but_a_super_admin(): void
    {
        $boss = $this->makeUser('Super Admin', ['name' => 'Hidden Boss', 'email' => 'boss@example.com']);
        $this->makeUser('Sales Agent', ['name' => 'Visible Agent', 'email' => 'agent@example.com']);

        $this->signInAs('Admin');
        $this->get('/admin/users')->assertSee('Visible Agent')->assertDontSee('Hidden Boss')->assertDontSee('boss@example.com');
        $this->get('/admin/users?search=Boss')->assertDontSee('Hidden Boss');

        $this->signInAs('Super Admin');
        $this->get('/admin/users')->assertSee('Visible Agent')->assertSee('Hidden Boss');
        $this->get("/admin/users/{$boss->id}/edit")->assertOk()->assertSee('Hidden Boss');
    }

    public function test_an_admin_cannot_reach_a_super_admin_by_typing_the_address(): void
    {
        $boss = $this->makeUser('Super Admin', ['name' => 'Hidden Boss']);
        $hash = $boss->password;
        $this->signInAs('Admin');

        $this->get("/admin/users/{$boss->id}/edit")->assertNotFound();
        $this->put("/admin/users/{$boss->id}", ['name' => 'Taken Over', 'email' => 'x@example.com', 'password' => 'new-pass', 'roles' => [$this->roleId('Admin')]])->assertNotFound();
        $this->delete("/admin/users/{$boss->id}")->assertNotFound();
        $this->post('/admin/users/bulk-delete', ['ids' => [$boss->id]])->assertRedirect('/admin/users');

        $boss->refresh();
        $this->assertSame('Hidden Boss', $boss->name);
        $this->assertSame($hash, $boss->password);
        $this->assertTrue($boss->hasRole('Super Admin'));
    }

    public function test_only_a_super_admin_is_offered_and_may_give_the_super_admin_role(): void
    {
        $superAdminId = $this->roleId('Super Admin');

        $this->signInAs('Admin');
        $this->get('/admin/users/create')->assertOk()->assertDontSee('Super Admin');
        $this->post('/admin/users', $this->form(['roles' => [$superAdminId]]))->assertSessionHasErrors('roles.0'); // a crafted request fails too
        $this->assertNull(User::firstWhere('email', 'nadia@example.com'));

        $this->signInAs('Super Admin');
        $this->get('/admin/users/create')->assertOk()->assertSee('Super Admin');
        $this->post('/admin/users', $this->form(['roles' => [$superAdminId]]))->assertRedirect('/admin/users');
        $this->assertTrue(User::firstWhere('email', 'nadia@example.com')->hasRole('Super Admin'));
    }

    // ---- who may open it -----------------------------------------------------------------------------------------

    #[DataProvider('adminRoles')]
    public function test_admins_and_super_admins_manage_users(string $role): void
    {
        $this->signInAs($role);
        $user = $this->makeUser('Sales Agent');

        $this->get('/admin/users')->assertOk();
        $this->get('/admin/users/create')->assertOk();
        $this->get("/admin/users/{$user->id}/edit")->assertOk();
    }

    #[DataProvider('otherRoles')]
    public function test_the_other_roles_are_sent_back_to_the_dashboard(string $role): void
    {
        $this->signInAs($role);
        $user = $this->makeUser('Sales Agent');

        $this->get('/admin/users')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/users/create')->assertRedirect(route('admin.dashboard'));
        $this->get("/admin/users/{$user->id}/edit")->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/users', $this->form())->assertForbidden();
        $this->put("/admin/users/{$user->id}", $this->form())->assertForbidden();
        $this->delete("/admin/users/{$user->id}")->assertForbidden();
        $this->assertNull(User::firstWhere('email', 'nadia@example.com'));
        $this->assertNotNull(User::find($user->id));
    }

    public function test_guests_go_to_the_login_page(): void
    {
        $this->get('/admin/users')->assertRedirect(route('admin.login'));
    }

    public static function adminRoles(): array
    {
        return ['Super Admin' => ['Super Admin'], 'Admin' => ['Admin']];
    }

    public static function otherRoles(): array
    {
        return ['Content Editor' => ['Content Editor'], 'Sales Manager' => ['Sales Manager'], 'Sales Agent' => ['Sales Agent']];
    }
}
