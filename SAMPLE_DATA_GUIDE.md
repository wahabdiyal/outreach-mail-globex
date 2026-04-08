# Sample Data & Seeding Guide

This guide explains the sample data created by the seeders, including bloggers and campaigns.

## Running All Seeders

```bash
# Fresh database with all sample data
php artisan migrate:fresh --seed

# Or just run seeders without migrations
php artisan db:seed

# Run specific seeder
php artisan db:seed --class=BloggerSeeder
php artisan db:seed --class=CampaignSeeder
```

## Sample Bloggers

### Your Email Bloggers

#### 1. Rana Wahab
- **Email:** rana.wahab.146@gmail.com
- **Website:** https://ranawahab.com
- **Niche:** Technology
- **Country:** Pakistan
- **Domain Rating:** 28
- **Monthly Traffic:** 15,000
- **Pricing:**
  - Guest Posting: $150
  - Link Insertion: $100
  - Press Release: $200
- **Status:** Active
- **Email Quality:** 95/100
- **Notes:** Active tech blogger, responsive to outreach

#### 2. Rafiul Wahab
- **Email:** rafiulwahab1@gmail.com
- **Website:** https://rafiulwahab.com
- **Niche:** Digital Marketing
- **Country:** Pakistan
- **Domain Rating:** 32
- **Monthly Traffic:** 45,000
- **Pricing:**
  - Guest Posting: $250
  - Link Insertion: $150
  - Press Release: $300
- **Status:** Active
- **Email Quality:** 98/100
- **Notes:** Highly engaged audience, good conversion rates

### Additional Sample Bloggers (8 more)

All bloggers are active with email quality scores between 89-97. Here's the complete list:

| Name | Email | Niche | Country | DR | Traffic | Status |
|------|-------|-------|---------|----|---------|----|
| Sarah Tech Blog | sarah@techblog.com | Technology | USA | 35 | 65K | Active |
| Marketing Masters | contact@marketingmasters.com | Digital Marketing | USA | 40 | 120K | Active |
| Business Insider Pakistan | submissions@bizpak.pk | Business | Pakistan | 38 | 85K | Active |
| SEO Tips Daily | editor@seotipsdaily.com | SEO | India | 32 | 52K | Active |
| Content Marketing Lab | partnerships@contentmarketinglab.com | Content Marketing | USA | 36 | 78K | Active |
| Web Development Weekly | hello@webdevweekly.com | Web Development | UK | 30 | 42K | Active |
| Social Media Strategy | contact@socialmediastr.com | Social Media | Australia | 34 | 67K | Active |
| E-commerce Insights | writers@ecommerceinsights.com | E-commerce | Canada | 37 | 95K | Active |

**Total Bloggers:** 10 (all active and ready for campaigns)

## Sample Campaigns

5 pre-configured campaigns are created with the following details:

### 1. Tech Blog Guest Posts - Q2 2024
- **Type:** Guest Posting
- **Target:** 50 bloggers
- **Status:** Draft (not started)
- **Scheduled:** 2 days from now
- **Filters:**
  - Domain Rating: 25-45
  - Niche: Technology
  - Country: USA
- **Priority:** High (1)
- **Auto-matched:** ~5 bloggers from your database

### 2. Digital Marketing Links - March 2024
- **Type:** Link Insertion
- **Target:** 30 bloggers
- **Status:** Draft
- **Scheduled:** 5 days from now
- **Filters:**
  - Domain Rating: 30+
  - Niche: Digital Marketing
  - Traffic: 40K+
- **Priority:** Medium (2)
- **Auto-matched:** ~3-4 bloggers

### 3. Product Launch Press Release Distribution
- **Type:** Press Release
- **Target:** 40 bloggers
- **Status:** Draft
- **Scheduled:** 7 days from now
- **Filters:**
  - Domain Rating: 28+
  - Niche: Business
- **Priority:** Medium (3)
- **Auto-matched:** ~1-2 bloggers

### 4. Pricing Research - Content Marketing
- **Type:** Price Check
- **Target:** 25 bloggers
- **Status:** Draft
- **Scheduled:** 10 days from now
- **Filters:**
  - Domain Rating: 20+
  - Niche: Content Marketing
- **Priority:** Low (4)
- **Auto-matched:** ~1 blogger

### 5. Active SEO Campaign - 2024
- **Type:** Link Insertion
- **Target:** 35 bloggers
- **Status:** Scheduled (ready to run)
- **Scheduled:** 1 hour from now
- **Filters:**
  - Domain Rating: 32+
  - Niche: SEO
  - Traffic: 50K+
- **Priority:** High (1)
- **Auto-matched:** ~1-2 bloggers

## Campaign Types Explained

### Guest Posting
Send outreach emails to bloggers offering to write guest articles for their websites.

**Use Case:** Build backlinks and brand awareness by contributing content.

### Link Insertion
Reach out to existing content for opportunities to add links to your websites within relevant content.

**Use Case:** Add links to existing high-quality articles at no cost.

### Press Release
Distribute press releases about company news, product launches, or major announcements.

**Use Case:** Generate publicity and media coverage.

### Price Check
Send inquiry emails to determine pricing for guest posting and link insertion services.

**Use Case:** Research market rates and build a pricing database.

## Testing the System

### Step 1: View Sample Data
```bash
php artisan tinker

# View bloggers
>>> App\Models\Blogger::all();

# View campaigns
>>> App\Models\Campaign::all();

# View bloggers in campaign
>>> $campaign = App\Models\Campaign::find(5);
>>> $campaign->bloggers;
```

### Step 2: Launch a Campaign
```bash
# Launch the active SEO campaign
php artisan campaign:launch 5 --workers=3

# Or in tinker:
>>> $campaign = App\Models\Campaign::find(5);
>>> $campaign->launch();
```

### Step 3: Monitor Progress
```bash
# Watch campaign status in real-time
php artisan campaign:status 5 --watch

# Check workers
php artisan campaign:workers 5
```

### Step 4: Test Pause/Resume
```bash
# Pause the campaign
php artisan campaign:pause 5 --reason="Testing pause feature"

# Resume
php artisan campaign:resume 5
```

## Modifying Sample Data

### Add More Bloggers

```bash
php artisan tinker
```

```php
use App\Models\Blogger;

// Create new blogger
$blogger = Blogger::create([
    'name' => 'Your Blog',
    'email' => 'contact@yourblog.com',
    'website' => 'https://yourblog.com',
    'domain_rating' => 35,
    'monthly_traffic' => 75000,
    'niche' => 'Technology',
    'country' => 'USA',
    'language' => 'en',
    'guest_posting_price' => 300,
    'link_insertion_price' => 200,
    'press_release_price' => 400,
    'currency' => 'USD',
    'status' => 'active',
    'email_quality_score' => 92,
]);
```

### Create Custom Campaign

```php
use App\Models\Campaign;
use App\Models\User;

$admin = User::find(1);

$campaign = Campaign::create([
    'name' => 'My Custom Campaign',
    'type' => 'guest_posting',
    'description' => 'Custom campaign description',
    'target_count' => 20,
    'user_id' => $admin->id,
    'filters' => [
        'min_dr' => 25,
        'niche' => 'Technology',
    ],
    'status' => 'draft',
    'primary_template_id' => 1,
]);

// Add bloggers to campaign
$bloggers = Blogger::byNiche('Technology')->limit(20)->pluck('id');
$campaign->bloggers()->attach($bloggers);
```

### Modify Existing Campaign

```php
$campaign = Campaign::find(1);

// Update target
$campaign->update([
    'target_count' => 75,
    'filters' => [
        'min_dr' => 30,
        'niche' => 'Technology',
    ],
]);

// Save changes
$campaign->save();
```

## Database Structure

### Bloggers Table
- id, name, email, website, domain_rating, monthly_traffic
- niche, country, language
- contact_info, social_links
- guest_posting_price, link_insertion_price, press_release_price, currency
- email_quality_score, last_contacted, contact_count, reply_count, reply_rate
- status, notes, metadata
- created_at, updated_at, deleted_at

### Campaigns Table
- id, uuid, user_id
- name, slug, type, description
- target_count, sent_count, delivered_count, opened_count, clicked_count
- replied_count, positive_reply_count, negative_reply_count
- primary_template_id, followup_template_id
- filters (JSON), settings (JSON)
- status, priority, is_recurring
- scheduled_for, started_at, completed_at
- performance_metrics (JSON)
- created_at, updated_at

### Campaign Blogger Pivot
- campaign_id, blogger_id
- status (queued, sent, replied, etc.)
- sent_at, replied_at, opened_at, clicked_at
- created_at, updated_at

## API Testing

You can also interact with sample data via API:

```bash
# Get all bloggers
curl -X GET http://localhost:8000/api/bloggers \
  -H "Authorization: Bearer YOUR_API_TOKEN"

# Get campaign
curl -X GET http://localhost:8000/api/campaigns/1 \
  -H "Authorization: Bearer YOUR_API_TOKEN"

# Launch campaign
curl -X POST http://localhost:8000/api/campaigns/1/launch \
  -H "Authorization: Bearer YOUR_API_TOKEN"
```

## Resetting Sample Data

If you want to start fresh:

```bash
# Delete everything and reseed
php artisan migrate:fresh --seed

# Or just delete specific models
php artisan tinker
>>> App\Models\Blogger::truncate();
>>> App\Models\Campaign::truncate();
>>> App\Models\SentEmail::truncate();

# Then reseed
>>> exit
php artisan db:seed --class=BloggerSeeder
php artisan db:seed --class=CampaignSeeder
```

## Key Features to Test

1. **Campaign Launch** - Start a campaign and watch it process
2. **Pause/Resume** - Pause and resume from checkpoint
3. **Worker Monitoring** - Check worker health
4. **Progress Tracking** - View real-time campaign progress
5. **Email Sending** - Simulate email sending to bloggers
6. **Reply Processing** - Test reply handling
7. **Retry Logic** - Watch failed emails retry
8. **Rate Limiting** - Verify rate limiting works

## What's Next?

1. **Add Gmail Account** - Connect a real Gmail account for sending
2. **Create Email Templates** - Customize email content
3. **Test Campaign** - Launch a campaign with real email addresses
4. **Monitor Results** - Track opens, clicks, and replies
5. **Adjust Settings** - Fine-tune campaign parameters
6. **Scale Up** - Add more bloggers and campaigns

## Troubleshooting

### Campaigns show no bloggers
```php
>>> App\Models\Blogger::count(); // Check if bloggers exist
>>> App\Models\Campaign::find(1)->bloggers; // Check pivot data
```

### Can't launch campaign
```php
>>> $c = App\Models\Campaign::find(5);
>>> $c->status; // Check status
>>> $c->primary_template_id; // Check template
>>> $c->target_count; // Check target
```

### No emails being sent
- Check Gmail account is connected and verified
- Check email templates exist
- Check queue workers are running
- Check campaign status is 'running'

For more help, see CAMPAIGN_SETUP.md and SEEDING_GUIDE.md
