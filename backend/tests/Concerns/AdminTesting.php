<?php

namespace Tests\Concerns;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Spatie\Permission\Models\Role;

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
    }

    protected function makeUser(string $role = 'Super Admin', array $attributes = []): User
    {
        Role::findOrCreate($role, 'web');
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
