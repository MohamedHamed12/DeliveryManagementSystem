<?php

namespace Modules\User\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create Permissions
        $permissions = [
            'manage drivers',
            'view all reports',
            'start shift',
            'assign deliveries',
            'view own tasks'
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'api'); // Using 'api' guard for Sanctum
        }

        // Create Roles and Assign Permissions
        
        // 1. Admin
        $adminRole = Role::findOrCreate('admin', 'api');
        $adminRole->givePermissionTo(Permission::all());

        // 2. Driver
        $driverRole = Role::findOrCreate('driver', 'api');
        $driverRole->givePermissionTo(['start shift', 'view own tasks']);

        // 3. Dispatcher
        $dispatcherRole = Role::findOrCreate('dispatcher', 'api');
        $dispatcherRole->givePermissionTo(['assign deliveries', 'view all reports']);
    }
}
