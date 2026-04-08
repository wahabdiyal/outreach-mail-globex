# Database Seeding Guide

This guide explains how to seed roles, permissions, and users in the system.

## Seeders Overview

### 1. RolePermissionSeeder
Creates roles and permissions for the application:

**Roles:**
- `admin` - Full system access
- `manager` - Campaign and blogger management
- `user` - Basic dashboard and reporting access
- `api` - API-only access

**Permissions:** 40+ granular permissions for fine-grained access control

### 2. AdminUserSeeder
Creates the primary admin user with ID 1:

- **Email:** admin@outreach.com
- **Password:** Admin@123
- **Role:** admin (all permissions)

### 3. SampleUsersSeeder
Creates sample users for testing different roles:

- **Manager User:** manager@outreach.com / Manager@123
- **Regular User:** user@outreach.com / User@123

### 4. EmailTemplateSeeder
Creates default email templates

## Running Seeders

### Fresh Database Setup (Recommended)

```bash
# Run migrations and all seeders
php artisan migrate:fresh --seed
```

This will:
- Drop all tables
- Run all migrations
- Seed all data
- Create admin user with ID 1

### Run Specific Seeders

```bash
# Run only role/permission seeder
php artisan db:seed --class=RolePermissionSeeder

# Run only admin user seeder
php artisan db:seed --class=AdminUserSeeder

# Run sample users seeder
php artisan db:seed --class=SampleUsersSeeder

# Run all seeders (without recreating tables)
php artisan db:seed
```

### Reset and Reseed

```bash
# Reset database completely
php artisan migrate:fresh

# Then seed
php artisan db:seed

# Or combine
php artisan migrate:fresh --seed
```

## Default Users

After seeding, you have these login accounts:

| Email | Password | Role | Permissions |
|-------|----------|------|-------------|
| admin@outreach.com | Admin@123 | admin | All |
| manager@outreach.com | Manager@123 | manager | Campaign management, blogger management, reports |
| user@outreach.com | User@123 | user | Dashboard, reports, basic access |

## Permissions List

### Dashboard
- `view dashboard`

### Blogger Management
- `manage bloggers`
- `create blogger`
- `edit blogger`
- `delete blogger`
- `import bloggers`
- `export bloggers`

### Campaign Management
- `manage campaigns`
- `create campaign`
- `edit campaign`
- `delete campaign`
- `launch campaign`
- `pause campaign`
- `resume campaign`
- `view campaign reports`

### Email Templates
- `manage templates`
- `create template`
- `edit template`
- `delete template`
- `duplicate template`
- `test template`

### Gmail Accounts
- `manage gmail accounts`
- `connect gmail`
- `disconnect gmail`
- `view gmail stats`

### Reports & Analytics
- `view reports`
- `view campaign analytics`
- `view blogger analytics`
- `view email analytics`

### Settings
- `manage settings`
- `manage general settings`
- `manage email settings`
- `manage rate limits`

### User Management
- `manage users`
- `create user`
- `edit user`
- `delete user`
- `assign roles`

### Blacklist
- `manage blacklist`
- `add to blacklist`
- `remove from blacklist`
- `view blacklist`

### Data Management
- `export data`
- `import data`
- `delete data`

### API
- `api access`
- `create api token`
- `revoke api token`

### Price Quotes
- `manage quotes`
- `verify quote`

### System
- `view logs`
- `manage workers`
- `check worker health`

## Role Permissions Matrix

### Admin
✓ All 40+ permissions

### Manager
✓ Dashboard access
✓ Blogger management (create, edit, import, export)
✓ Campaign management (create, edit, launch, pause, resume)
✓ Template management (create, edit, duplicate, test)
✓ Gmail account viewing
✓ Reports & analytics
✓ Blacklist management
✓ Quote verification
✓ Data export/import
✓ Worker health checks
✗ User management
✗ Settings management
✗ System administration

### User
✓ Dashboard access
✓ Campaign management (view)
✓ Campaign reports
✓ Gmail stats viewing
✓ Reporting & analytics
✓ Data export
✗ Create/edit campaigns or bloggers
✗ User management
✗ System administration

### API
✓ API access only
✗ Web dashboard access

## Creating Custom Users

### Via Artisan Tinker

```bash
php artisan tinker
```

```php
use App\Models\User;
use Spatie\Permission\Models\Role;

$user = User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => bcrypt('password'),
    'email_verified_at' => now(),
]);

$role = Role::where('name', 'manager')->first();
$user->assignRole($role);
```

### Via Model Factory

```bash
php artisan tinker
```

```php
use App\Models\User;

User::factory(10)->create()->each(function ($user) {
    $user->assignRole('user');
});
```

## Adding Permissions to Roles

```php
use Spatie\Permission\Models\Role, Permission;

$role = Role::where('name', 'manager')->first();

// Add single permission
$role->givePermissionTo('delete blogger');

// Add multiple permissions
$role->givePermissionTo([
    'create user',
    'edit user',
]);

// Sync permissions (replace all)
$role->syncPermissions([
    'view dashboard',
    'manage campaigns',
]);

// Remove permission
$role->revokePermissionTo('manage users');
```

## Assigning Roles to Users

```php
use App\Models\User;
use Spatie\Permission\Models\Role;

$user = User::find(1);
$role = Role::where('name', 'manager')->first();

// Assign role
$user->assignRole($role);

// Assign by name
$user->assignRole('admin');

// Assign multiple roles
$user->syncRoles(['manager', 'user']);

// Remove role
$user->removeRole('user');
```

## Checking Permissions

```php
// Check if user has permission
$user->hasPermissionTo('manage campaigns');

// Check if user has role
$user->hasRole('admin');

// Check multiple permissions (any)
$user->hasAnyPermission(['create blogger', 'edit blogger']);

// Check multiple permissions (all)
$user->hasAllPermissions(['create blogger', 'edit blogger']);

// In middleware/routes
auth()->user()->can('manage campaigns');
```

## Resetting Everything

```bash
# Reset database completely, clearing all users and permissions
php artisan migrate:fresh

# Re-seed with fresh admin user
php artisan db:seed

# Check what was created
php artisan tinker
>>> App\Models\User::all();
>>> Spatie\Permission\Models\Role::all();
>>> Spatie\Permission\Models\Permission::count();
```

## Troubleshooting

### Permissions not working

```bash
# Clear permission cache
php artisan permission:cache-reset
```

### Seeder fails with "SQLSTATE[HY000]: General error: 1030"

```bash
# Run with fresh migrations
php artisan migrate:fresh --seed
```

### Admin user not created

```bash
# Check if user exists
php artisan tinker
>>> App\Models\User::where('email', 'admin@outreach.com')->first();

# Manually create if missing
>>> App\Models\User::create(['id' => 1, 'name' => 'Admin', 'email' => 'admin@outreach.com', 'password' => bcrypt('Admin@123')]);
>>> $user->assignRole('admin');
```

### Can't login

- Email: admin@outreach.com
- Password: Admin@123
- Make sure migrations were run
- Make sure email_verified_at is set

## Production Recommendations

1. **Change default passwords** immediately after seeding
2. **Create strong password policy** enforcement
3. **Audit user access** regularly
4. **Enable two-factor authentication** for admin accounts
5. **Log all permission changes** via activity log
6. **Review role assignments** periodically

## Next Steps

After seeding:

1. **Login** with admin@outreach.com / Admin@123
2. **Create your own user** with appropriate role
3. **Add Gmail accounts** for sending
4. **Create bloggers database**
5. **Create email templates**
6. **Launch your first campaign**
