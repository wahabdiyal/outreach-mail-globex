<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()['cache']->forget('spatie.permission.cache');

        // Create permissions
        $permissions = [
            // Dashboard
            'view dashboard',

            // Blogger Management
            'manage bloggers',
            'create blogger',
            'edit blogger',
            'delete blogger',
            'import bloggers',
            'export bloggers',

            // Campaign Management
            'manage campaigns',
            'create campaign',
            'edit campaign',
            'delete campaign',
            'launch campaign',
            'pause campaign',
            'resume campaign',
            'view campaign reports',

            // Email Templates
            'manage templates',
            'create template',
            'edit template',
            'delete template',
            'duplicate template',
            'test template',

            // Gmail Accounts
            'manage gmail accounts',
            'connect gmail',
            'disconnect gmail',
            'view gmail stats',

            // Reports & Analytics
            'view reports',
            'view campaign analytics',
            'view blogger analytics',
            'view email analytics',

            // Settings
            'manage settings',
            'manage general settings',
            'manage email settings',
            'manage rate limits',

            // User Management
            'manage users',
            'create user',
            'edit user',
            'delete user',
            'assign roles',

            // Blacklist
            'manage blacklist',
            'add to blacklist',
            'remove from blacklist',
            'view blacklist',

            // Data Management
            'export data',
            'import data',
            'delete data',

            // API
            'api access',
            'create api token',
            'revoke api token',

            // Price Quotes
            'manage quotes',
            'verify quote',

            // System
            'view logs',
            'manage workers',
            'check worker health',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            );
        }

        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $managerRole = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $apiRole = Role::firstOrCreate(['name' => 'api', 'guard_name' => 'api']);

        // Admin: All permissions
        $adminRole->syncPermissions(Permission::where('guard_name', 'web')->get());

        // Manager: Campaign and blogger management
        $managerRole->syncPermissions([
            'view dashboard',

            'manage bloggers',
            'create blogger',
            'edit blogger',
            'import bloggers',
            'export bloggers',

            'manage campaigns',
            'create campaign',
            'edit campaign',
            'launch campaign',
            'pause campaign',
            'resume campaign',
            'view campaign reports',

            'manage templates',
            'create template',
            'edit template',
            'duplicate template',
            'test template',

            'manage gmail accounts',
            'connect gmail',
            'view gmail stats',

            'view reports',
            'view campaign analytics',
            'view blogger analytics',
            'view email analytics',

            'manage blacklist',
            'add to blacklist',
            'view blacklist',

            'manage quotes',
            'verify quote',

            'export data',
            'import data',

            'view logs',
            'check worker health',
        ]);

        // User: Basic access
        $userRole->syncPermissions([
            'view dashboard',

            'view reports',
            'view campaign analytics',
            'view blogger analytics',

            'manage campaigns',
            'view campaign reports',

            'view gmail stats',

            'view blacklist',

            'export data',
        ]);

        // API Role: Create API-specific permissions
        $apiAccessPermission = Permission::firstOrCreate(
            ['name' => 'api access', 'guard_name' => 'api']
        );
        $apiRole->syncPermissions([$apiAccessPermission]);

        $this->command->info('Roles and Permissions created successfully!');
        $this->command->table(
            ['Permission Count', 'Role Count'],
            [[Permission::count(), Role::count()]]
        );
    }
}
