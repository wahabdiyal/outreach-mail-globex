<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if admin user already exists
        if (User::where('email', 'admin@outreach.com')->exists()) {
            $this->command->warn('Admin user already exists!');
            return;
        }

        // Create admin user with ID 1
        $admin = User::create([
            'id' => 1,
            'name' => 'Administrator',
            'email' => 'admin@outreach.com',
            'password' => Hash::make('Admin@123'),
            'email_verified_at' => now(),
            'timezone' => 'UTC',
            'language' => 'en',
            'is_active' => true,
        ]);

        // Assign admin role
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $admin->assignRole($adminRole);
            $this->command->info("✓ Admin role assigned");
        }

        $this->command->info('Admin user created successfully!');
        $this->command->table(
            ['ID', 'Name', 'Email', 'Role'],
            [[$admin->id, $admin->name, $admin->email, 'admin']]
        );

        $this->command->line('');
        $this->command->comment('Admin Credentials:');
        $this->command->line('  Email: admin@outreach.com');
        $this->command->line('  Password: Admin@123');
        $this->command->warn('⚠️  Change this password immediately after first login!');
    }
}
