<?php

use App\Admin\Access;
use Illuminate\Database\Migrations\Migration;

/**
 * Who may do what used to be written in the code, by role name. It is now a list of permissions on each role, which the
 * Roles page edits. The built-in roles that exist get the permissions they always had, so nothing changes for anybody
 * until a Super Admin changes a role.
 */
return new class extends Migration
{
    public function up(): void
    {
        Access::grantDefaultsToExistingRoles();
    }

    /** The permissions stay: they are only used by the code that reads them. */
    public function down(): void {}
};
