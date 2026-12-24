<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = Role::findOrCreate('super_admin');
        Role::findOrCreate('panel_user');
        Role::findOrCreate('member');
        Role::findOrCreate('trainer');
        Role::findOrCreate('owner');

        // Keep super_admin in sync with all Shield permissions so Roles UI stays accurate.
        // Access is still gated by Filament Shield Gate::before for this role.
        if (class_exists(Permission::class)) {
            $superAdmin->syncPermissions(Permission::query()->get());
        }
    }
}
