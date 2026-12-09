<?php

namespace Database\Seeders;

use App\Admin\Access;
use App\Models\User;
use App\Support\FormDefaults;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // the built-in roles, each with the permissions it starts with (see Access::defaults)
        foreach (Access::BUILT_IN as $role) {
            Access::role($role);
        }

        $user = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@residential.test')],
            ['name' => env('ADMIN_NAME', 'Super Admin'), 'password' => env('ADMIN_PASSWORD', 'change-me')],
        );
        $user->assignRole('Super Admin');

        $this->call(SiteDefaultsSeeder::class);
        FormDefaults::install();
    }
}
