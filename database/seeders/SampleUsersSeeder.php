<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class SampleUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Sample Manager User
        if (!User::where('email', 'manager@outreach.com')->exists()) {
            $manager = User::create([
                'name' => 'Campaign Manager',
                'email' => 'manager@outreach.com',
                'password' => Hash::make('Manager@123'),
                'email_verified_at' => now(),
                'timezone' => 'UTC',
                'language' => 'en',
                'is_active' => true,
            ]);

            $managerRole = Role::where('name', 'manager')->first();
            if ($managerRole) {
                $manager->assignRole($managerRole);
            }

            $this->command->info('✓ Manager user created: manager@outreach.com');
        }

        // Sample Regular User
        if (!User::where('email', 'user@outreach.com')->exists()) {
            $user = User::create([
                'name' => 'Regular User',
                'email' => 'user@outreach.com',
                'password' => Hash::make('User@123'),
                'email_verified_at' => now(),
                'timezone' => 'UTC',
                'language' => 'en',
                'is_active' => true,
            ]);

            $userRole = Role::where('name', 'user')->first();
            if ($userRole) {
                $user->assignRole($userRole);
            }

            $this->command->info('✓ User created: user@outreach.com');
        }

        $this->command->newLine();
        $this->command->table(
            ['Email', 'Role', 'Password'],
            [
                ['manager@outreach.com', 'manager', 'Manager@123'],
                ['user@outreach.com', 'user', 'User@123'],
            ]
        );

        $this->command->warn('⚠️  Change these passwords in production!');
    }
}
