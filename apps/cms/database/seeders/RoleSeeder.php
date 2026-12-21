<?php

namespace Database\Seeders;

use App\Domain\Identity\Enums\Permission as CmsPermission;
use App\Domain\Identity\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * The three CMS roles, named by the Role enum, and `manage code` (custom scripts and CSS) for the
 * Administrator.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, 'web');
        }

        Permission::findOrCreate(CmsPermission::ManageCode->value, 'web');
        RoleModel::findByName(Role::Administrator->value, 'web')->givePermissionTo(CmsPermission::ManageCode->value);
    }
}
