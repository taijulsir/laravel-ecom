<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionName;
use App\Enums\Role as RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        foreach (RoleName::cases() as $role) {
            $record = Role::findOrCreate($role->value, 'web');

            // Keep changes made in the admin portal; only Super Admin always gets every permission.
            if ($role === RoleName::SuperAdmin || $record->wasRecentlyCreated) {
                $record->syncPermissions(array_column($role->permissions(), 'value'));
            }
        }
    }
}
