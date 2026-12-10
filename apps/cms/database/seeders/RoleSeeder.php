<?php

namespace Database\Seeders;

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
    public const string MANAGE_CODE = 'manage code';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Role::cases() as $role) {
            RoleModel::findOrCreate($role->value, 'web');
        }

        Permission::findOrCreate(self::MANAGE_CODE, 'web');
        RoleModel::findByName(Role::Administrator->value, 'web')->givePermissionTo(self::MANAGE_CODE);
    }
}
