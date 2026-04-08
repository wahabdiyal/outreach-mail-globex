<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Campaign;
use App\Models\User;
use App\Models\EmailTemplate;
use App\Models\Blogger;

class CampaignSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get admin user
        $adminUser = User::find(1);

        if (!$adminUser) {
            $this->command->error('Admin user not found. Run user seeder first.');
            return;
        }

        // Get templates
        $templates = EmailTemplate::all();

        if ($templates->isEmpty()) {
            $this->command->error('No email templates found. Run email template seeder first.');
            return;
        }

        // Get bloggers
        $bloggers = Blogger::all();

        if ($bloggers->isEmpty()) {
            $this->command->error('No bloggers found. Run blogger seeder first.');
            return;
        }

        $campaigns = [
            // Guest Posting Campaign
            [
                'name' => 'Tech Blog Guest Posts - Q2 2024',
                'type' => 'guest_posting',
                'description' => 'Outreach to technology bloggers for guest posting opportunities with focus on AI and machine learning content.',
                'target_count' => 50,
                'filters' => [
                    'min_dr' => 25,
                    'max_dr' => 45,
                    'niche' => 'Technology',
                    'country' => 'USA',
                ],
                'settings' => [
                    'batch_id' => null,
                    'rate_limit' => 10,
                    'max_retries' => 3,
                ],
                'status' => 'draft',
                'priority' => 1,
                'scheduled_for' => now()->addDays(2),
            ],

            // Link Insertion Campaign
            [
                'name' => 'Digital Marketing Links - March 2024',
                'type' => 'link_insertion',
                'description' => 'Link insertion campaign targeting digital marketing and SEO blogs. Focus on high-authority domains.',
                'target_count' => 30,
                'filters' => [
                    'min_dr' => 30,
                    'niche' => 'Digital Marketing',
                    'min_traffic' => 40000,
                ],
                'settings' => [
                    'batch_id' => null,
                    'rate_limit' => 15,
                    'max_retries' => 3,
                ],
                'status' => 'draft',
                'priority' => 2,
                'scheduled_for' => now()->addDays(5),
            ],

            // Press Release Campaign
            [
                'name' => 'Product Launch Press Release Distribution',
                'type' => 'press_release',
                'description' => 'Distribute press release about new product launch to business and tech media outlets.',
                'target_count' => 40,
                'filters' => [
                    'min_dr' => 28,
                    'niche' => 'Business',
                ],
                'settings' => [
                    'batch_id' => null,
                    'rate_limit' => 12,
                    'max_retries' => 2,
                ],
                'status' => 'draft',
                'priority' => 3,
                'scheduled_for' => now()->addDays(7),
            ],

            // Price Check Campaign
            [
                'name' => 'Pricing Research - Content Marketing',
                'type' => 'price_check',
                'description' => 'Research pricing for guest posting and link insertion opportunities in the content marketing niche.',
                'target_count' => 25,
                'filters' => [
                    'min_dr' => 20,
                    'niche' => 'Content Marketing',
                ],
                'settings' => [
                    'batch_id' => null,
                    'rate_limit' => 8,
                    'max_retries' => 3,
                ],
                'status' => 'draft',
                'priority' => 4,
                'scheduled_for' => now()->addDays(10),
            ],

            // Running campaign example
            [
                'name' => 'Active SEO Campaign - 2024',
                'type' => 'link_insertion',
                'description' => 'Ongoing link insertion campaign with verified high-quality websites.',
                'target_count' => 35,
                'filters' => [
                    'min_dr' => 32,
                    'niche' => 'SEO',
                    'min_traffic' => 50000,
                ],
                'settings' => [
                    'batch_id' => null,
                    'rate_limit' => 10,
                    'max_retries' => 3,
                ],
                'status' => 'scheduled',
                'priority' => 1,
                'scheduled_for' => now()->addHours(1),
            ],
        ];

        $primaryTemplate = $templates->where('type', 'initial')->first() ?? $templates->first();
        $followupTemplate = $templates->where('type', 'followup')->first() ?? $templates->skip(1)->first();

        foreach ($campaigns as $campaignData) {
            $campaign = Campaign::create([
                ...$campaignData,
                'user_id' => $adminUser->id,
                'primary_template_id' => $primaryTemplate?->id,
                'followup_template_id' => $followupTemplate?->id,
            ]);

            // Associate random bloggers with campaign
            $randomBloggers = $bloggers->random(min($campaignData['target_count'], $bloggers->count()));

            foreach ($randomBloggers as $blogger) {
                $campaign->bloggers()->attach($blogger->id, [
                    'status' => 'queued',
                ]);
            }

            $this->command->line("✓ Created campaign: {$campaign->name} ({$randomBloggers->count()} bloggers)");
        }

        $this->command->newLine();
        $this->command->info('✓ Campaign seeding completed!');
        $this->command->table(
            ['Total Campaigns', 'Draft', 'Scheduled', 'Running'],
            [[
                Campaign::count(),
                Campaign::where('status', 'draft')->count(),
                Campaign::where('status', 'scheduled')->count(),
                Campaign::where('status', 'running')->count(),
            ]]
        );
    }
}
