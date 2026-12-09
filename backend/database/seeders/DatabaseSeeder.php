<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Super Admin', 'Admin', 'Sales Manager', 'Sales Agent', 'Content Editor'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $user = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@residential.test')],
            ['name' => env('ADMIN_NAME', 'Super Admin'), 'password' => env('ADMIN_PASSWORD', 'change-me')],
        );
        $user->assignRole('Super Admin');

        $this->call(SiteDefaultsSeeder::class);
        \App\Support\FormDefaults::install();
    }
}
