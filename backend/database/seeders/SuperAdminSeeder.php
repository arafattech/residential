<?php

namespace Database\Seeders;

use App\Admin\Access;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The first admin of every install. The login is fixed here, nothing comes from .env.
 *
 * The user is created once. Running the seeder again never resets the name or the password, so a password
 * changed in /admin (Users) stays. Change PASSWORD after the first login on any server people can reach.
 */
class SuperAdminSeeder extends Seeder
{
    public const NAME = 'Super Admin';

    public const EMAIL = 'admin@admin.test';

    public const PASSWORD = 'Pilestone@2026';

    public function run(): void
    {
        Access::role(Access::SUPER_ADMIN); // the role is there before the user gets it, also when this seeder runs alone

        $user = User::firstOrCreate(
            ['email' => self::EMAIL],
            ['name' => self::NAME, 'password' => self::PASSWORD], // hashed by the User model's cast
        );
        $user->assignRole(Access::SUPER_ADMIN);
    }
}
