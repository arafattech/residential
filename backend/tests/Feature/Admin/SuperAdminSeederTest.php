<?php

namespace Tests\Feature\Admin;

use App\Admin\Access;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The Super Admin comes from the seeder with a fixed login; nothing about it is read from .env. */
class SuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_creates_the_super_admin_with_the_fixed_login(): void
    {
        $this->seed(SuperAdminSeeder::class);

        $user = User::where('email', SuperAdminSeeder::EMAIL)->firstOrFail();
        $this->assertSame(SuperAdminSeeder::NAME, $user->name);
        $this->assertTrue(Hash::check(SuperAdminSeeder::PASSWORD, $user->password));
        $this->assertTrue($user->hasRole(Access::SUPER_ADMIN));
        $this->assertSame(1, User::count());
    }

    public function test_the_whole_database_seeder_creates_it_too(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('email', SuperAdminSeeder::EMAIL)->firstOrFail()->hasRole(Access::SUPER_ADMIN));
    }

    public function test_the_login_does_not_depend_on_env(): void
    {
        putenv('ADMIN_EMAIL=somebody@else.test');
        putenv('ADMIN_PASSWORD=from-env');
        $_ENV['ADMIN_EMAIL'] = 'somebody@else.test';
        $_ENV['ADMIN_PASSWORD'] = 'from-env';

        try {
            $this->seed(SuperAdminSeeder::class);
        } finally {
            putenv('ADMIN_EMAIL');
            putenv('ADMIN_PASSWORD');
            unset($_ENV['ADMIN_EMAIL'], $_ENV['ADMIN_PASSWORD']);
        }

        $this->assertDatabaseHas('users', ['email' => SuperAdminSeeder::EMAIL]);
        $this->assertDatabaseMissing('users', ['email' => 'somebody@else.test']);
    }

    public function test_seeding_again_keeps_a_changed_password_and_does_not_add_a_second_user(): void
    {
        $this->seed(SuperAdminSeeder::class);
        User::where('email', SuperAdminSeeder::EMAIL)->firstOrFail()->update(['name' => 'Renamed', 'password' => 'a-new-password-1']);

        $this->seed(SuperAdminSeeder::class);

        $user = User::where('email', SuperAdminSeeder::EMAIL)->firstOrFail();
        $this->assertSame('Renamed', $user->name);
        $this->assertTrue(Hash::check('a-new-password-1', $user->password));
        $this->assertSame(1, User::count());
        $this->assertSame(1, $user->roles()->count());
    }

    public function test_the_seeded_login_opens_the_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/admin/login', ['email' => SuperAdminSeeder::EMAIL, 'password' => SuperAdminSeeder::PASSWORD])
            ->assertRedirect();
        $this->assertAuthenticated();
    }
}
