<?php

namespace Tests\Concerns;

use App\Admin\Access;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

/**
 * Helpers for tests of the admin panel (HTTP tests: the admin is plain Laravel routes and Blade, no Livewire).
 *
 *   $this->seedAdmin();                    roles, the admin user, site defaults, default forms
 *   $this->signInAs('Content Editor');     a user with that role is logged in
 */
trait AdminTesting
{
    protected function seedAdmin(): void
    {
        $this->seed(DatabaseSeeder::class);
        Page::query()->delete(); // the seeded pages: these tests start from a site with no pages and make their own
    }

    protected function makeUser(string $role = 'Super Admin', array $attributes = []): User
    {
        Access::role($role); // a built-in role comes with its starting permissions, another one with none
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    protected function signInAs(string $role = 'Super Admin', array $attributes = []): User
    {
        $user = $this->makeUser($role, $attributes);
        $this->actingAs($user);

        return $user;
    }
}
