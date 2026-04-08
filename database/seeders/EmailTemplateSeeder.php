<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run()
    {
        $templates = [
            [
                    'user_id' => 1,
                'name' => 'Guest Post Inquiry',
                'subject' => 'Guest Post Opportunity for {{website}}',
                'type' => 'initial',
                'language' => 'en',
                'body' => <<<'HTML'
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
        <h1 style="color: white; margin: 0;">Guest Post Opportunity</h1>
    </div>
    
    <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e0e0e0;">
        <p>Hello {{blogger_name}},</p>
        
        <p>I hope this email finds you well. I've been following your blog at <strong>{{website}}</strong> and I'm really impressed with your content about {{niche}}.</p>
        
        <p>I'm reaching out because we're looking to collaborate with authoritative blogs like yours for guest posting opportunities.</p>
        
        <p>We can provide:</p>
        <ul style="background: #fff; padding: 15px; border-left: 4px solid #667eea; margin: 20px 0;">
            <li>High-quality, well-researched content (1000+ words)</li>
            <li>Professional writing by native English speakers</li>
            <li>Relevant to your audience and niche</li>
            <li>Properly formatted with images if needed</li>
            <li>Unique content (100% plagiarism-free)</li>
        </ul>
        
        <p>Could you please let me know if you accept guest posts and what your rates are?</p>
        
        <p>Looking forward to your response!</p>
        
        <p>Best regards,<br>
        {{sender_name}}<br>
        Content Outreach Manager</p>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e0e0e0; text-align: center; font-size: 12px; color: #666;">
            <p>This email was sent by {{company_name}}.</p>
            <p>
                <a href="{{unsubscribe_link}}" style="color: #667eea; text-decoration: none;">Unsubscribe</a> | 
                <a href="{{website}}" style="color: #667eea; text-decoration: none;">Our Website</a>
            </p>
        </div>
    </div>
    
    <img src="{{tracking_pixel}}" width="1" height="1" style="display: none;" alt="">
</body>
</html>
HTML,
                'variables' => json_encode([
                    'blogger_name' => 'Blogger Name',
                    'website' => 'Blogger Website',
                    'niche' => 'Blog Niche',
                    'sender_name' => 'Sender Name',
                    'company_name' => 'Company Name',
                    'unsubscribe_link' => 'Unsubscribe URL',
                    'tracking_pixel' => 'Tracking Pixel URL',
                ]),
                'is_active' => true,
                'is_default' => true,
            ],
            [
                'user_id' => 1,
                'name' => 'Follow-up #1 (3 days)',
                'subject' => 'Following up: Guest Post Opportunity',
                'type' => 'followup',
                'language' => 'en',
                'body' => <<<'HTML'
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: #f0f7ff; padding: 30px; border-radius: 10px; border: 1px solid #cce0ff;">
        <p>Hello {{blogger_name}},</p>
        
        <p>I wanted to follow up on my previous email about guest posting opportunities for {{website}}.</p>
        
        <p>I understand you're busy, but I wanted to make sure this didn't get lost in your inbox.</p>
        
        <p>To make it easier, here's a quick summary:</p>
        
        <div style="background: white; padding: 15px; border-radius: 5px; margin: 15px 0; border: 1px solid #e0e0e0;">
            <p><strong>What we offer:</strong></p>
            <ul style="margin: 10px 0;">
                <li>High-quality guest posts</li>
                <li>Native English writers</li>
                <li>Niche-relevant content</li>
            </ul>
            <p><strong>What we need:</strong></p>
            <ul style="margin: 10px 0;">
                <li>Your guest post rates</li>
                <li>Content guidelines if any</li>
            </ul>
        </div>
        
        <p>Could you please let me know if this is something you'd be interested in?</p>
        
        <p>Thank you for your time!</p>
        
        <p>Best regards,<br>
        {{sender_name}}</p>
    </div>
</body>
</html>
HTML,
                'variables' => json_encode([
                    'blogger_name' => 'Blogger Name',
                    'website' => 'Blogger Website',
                    'sender_name' => 'Sender Name',
                ]),
                'is_active' => true,
                'is_default' => true,
            ],
        ];

        foreach ($templates as $template) {
            EmailTemplate::create($template);
        }
    }
}