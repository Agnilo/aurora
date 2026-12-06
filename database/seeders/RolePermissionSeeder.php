<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Install role definitions only; never grant a role to a user.
        CoreSeedData::install(['roles', 'permissions', 'role_has_permissions']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
