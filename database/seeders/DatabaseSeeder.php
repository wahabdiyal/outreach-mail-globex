<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Run seeders in order
        $this->call([
            RolePermissionSeeder::class,
            AdminUserSeeder::class,
            SampleUsersSeeder::class,
            EmailTemplateSeeder::class,
            BloggerSeeder::class,
            CampaignSeeder::class,
        ]);

        $this->command->newLine();
        $this->command->info('✓ Database seeding completed!');
        $this->command->warn('✓ Ready to use! Login with: admin@outreach.com / Admin@123');
    }
}
