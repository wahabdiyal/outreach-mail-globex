<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Blogger;

class BloggerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $bloggers = [
            // User provided emails
            [
                'name' => 'Rana Wahab',
                'email' => 'rana.wahab.146@gmail.com',
                'website' => 'https://ranawahab.com',
                'domain_rating' => 28,
                'monthly_traffic' => 15000,
                'niche' => 'Technology',
                'country' => 'Pakistan',
                'language' => 'en',
                'guest_posting_price' => 150.00,
                'link_insertion_price' => 100.00,
                'press_release_price' => 200.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 95,
                'notes' => 'Active tech blogger, responsive to outreach',
            ],
            [
                'name' => 'Rafiul Wahab',
                'email' => 'rafiulwahab1@gmail.com',
                'website' => 'https://rafiulwahab.com',
                'domain_rating' => 32,
                'monthly_traffic' => 45000,
                'niche' => 'Digital Marketing',
                'country' => 'Pakistan',
                'language' => 'en',
                'guest_posting_price' => 250.00,
                'link_insertion_price' => 150.00,
                'press_release_price' => 300.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 98,
                'notes' => 'Highly engaged audience, good conversion rates',
            ],

            // Additional sample bloggers
            [
                'name' => 'Sarah Tech Blog',
                'email' => 'sarah@techblog.com',
                'website' => 'https://techblog.com',
                'domain_rating' => 35,
                'monthly_traffic' => 65000,
                'niche' => 'Technology',
                'country' => 'USA',
                'language' => 'en',
                'guest_posting_price' => 300.00,
                'link_insertion_price' => 200.00,
                'press_release_price' => 400.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 92,
                'notes' => 'Well-established tech publication',
            ],
            [
                'name' => 'Marketing Masters',
                'email' => 'contact@marketingmasters.com',
                'website' => 'https://marketingmasters.com',
                'domain_rating' => 40,
                'monthly_traffic' => 120000,
                'niche' => 'Digital Marketing',
                'country' => 'USA',
                'language' => 'en',
                'guest_posting_price' => 500.00,
                'link_insertion_price' => 350.00,
                'press_release_price' => 600.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 96,
                'notes' => 'Premium marketing blog, high authority',
            ],
            [
                'name' => 'Business Insider Pakistan',
                'email' => 'submissions@bizpak.pk',
                'website' => 'https://businesspakistan.com',
                'domain_rating' => 38,
                'monthly_traffic' => 85000,
                'niche' => 'Business',
                'country' => 'Pakistan',
                'language' => 'en',
                'guest_posting_price' => 200.00,
                'link_insertion_price' => 125.00,
                'press_release_price' => 250.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 91,
                'notes' => 'Local business news source',
            ],
            [
                'name' => 'SEO Tips Daily',
                'email' => 'editor@seotipsdaily.com',
                'website' => 'https://seotipsdaily.com',
                'domain_rating' => 32,
                'monthly_traffic' => 52000,
                'niche' => 'SEO',
                'country' => 'India',
                'language' => 'en',
                'guest_posting_price' => 180.00,
                'link_insertion_price' => 120.00,
                'press_release_price' => 220.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 89,
                'notes' => 'Focused on SEO audience',
            ],
            [
                'name' => 'Content Marketing Lab',
                'email' => 'partnerships@contentmarketinglab.com',
                'website' => 'https://contentmarketinglab.com',
                'domain_rating' => 36,
                'monthly_traffic' => 78000,
                'niche' => 'Content Marketing',
                'country' => 'USA',
                'language' => 'en',
                'guest_posting_price' => 350.00,
                'link_insertion_price' => 200.00,
                'press_release_price' => 450.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 94,
                'notes' => 'Excellent content team',
            ],
            [
                'name' => 'Web Development Weekly',
                'email' => 'hello@webdevweekly.com',
                'website' => 'https://webdevweekly.com',
                'domain_rating' => 30,
                'monthly_traffic' => 42000,
                'niche' => 'Web Development',
                'country' => 'UK',
                'language' => 'en',
                'guest_posting_price' => 220.00,
                'link_insertion_price' => 140.00,
                'press_release_price' => 280.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 90,
                'notes' => 'Developer-focused audience',
            ],
            [
                'name' => 'Social Media Strategy',
                'email' => 'contact@socialmediastr.com',
                'website' => 'https://socialmediastr.com',
                'domain_rating' => 34,
                'monthly_traffic' => 67000,
                'niche' => 'Social Media',
                'country' => 'Australia',
                'language' => 'en',
                'guest_posting_price' => 280.00,
                'link_insertion_price' => 180.00,
                'press_release_price' => 350.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 93,
                'notes' => 'Strong social media following',
            ],
            [
                'name' => 'E-commerce Insights',
                'email' => 'writers@ecommerceinsights.com',
                'website' => 'https://ecommerceinsights.com',
                'domain_rating' => 37,
                'monthly_traffic' => 95000,
                'niche' => 'E-commerce',
                'country' => 'Canada',
                'language' => 'en',
                'guest_posting_price' => 400.00,
                'link_insertion_price' => 250.00,
                'press_release_price' => 500.00,
                'currency' => 'USD',
                'status' => 'active',
                'email_quality_score' => 97,
                'notes' => 'Premium e-commerce publication',
            ],
        ];

        foreach ($bloggers as $blogger) {
            Blogger::create($blogger);
        }

        $this->command->info('✓ Created ' . count($bloggers) . ' sample bloggers');
        $this->command->table(
            ['Total Bloggers', 'Active Status'],
            [[Blogger::count(), Blogger::where('status', 'active')->count()]]
        );
    }
}
