<?php

namespace Database\Seeders;

use App\Admin\Access;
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

        $this->call(SuperAdminSeeder::class); // the first login, fixed in that file (nothing from .env)
        $this->call(SiteDefaultsSeeder::class);
        $this->call(DefaultPagesSeeder::class); // Home, About, Contact... pages and their images (a new database has no page at all)
        FormDefaults::install();
    }
}
