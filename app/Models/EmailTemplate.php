<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class EmailTemplate extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'name',
        'subject',
        'body',
        'type',
        'language',
        'variables',
        'personalization_rules',
        'priority',
        'usage_count',
        'success_rate',
        'reply_rate',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'variables' => 'array',
        'personalization_rules' => 'array',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'success_rate' => 'decimal:2',
        'reply_rate' => 'decimal:2',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'subject', 'type', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function campaigns()
    {
        return $this->hasMany(Campaign::class, 'primary_template_id');
    }

    public function followupCampaigns()
    {
        return $this->hasMany(Campaign::class, 'followup_template_id');
    }

    public function sentEmails()
    {
        return $this->hasMany(SentEmail::class, 'template_id');
    }

    // Methods
    public function render(array $data): array
    {
        $subject = $this->subject;
        $body = $this->body;
        
        // Replace variables
        foreach ($data as $key => $value) {
            $placeholder = "{{{$key}}}";
            $subject = str_replace($placeholder, $value, $subject);
            $body = str_replace($placeholder, $value, $body);
        }
        
        // Generate tracking token
        $trackingToken = bin2hex(random_bytes(16));
        
        // Add tracking pixel
        $trackingPixel = route('track.email.open', ['token' => $trackingToken]);
        $body = str_replace('</body>', "<img src='{$trackingPixel}' width='1' height='1' style='display:none;'/></body>", $body);
        
        // Add click tracking
        $body = preg_replace_callback(
            '/href=["\'](https?:\/\/[^"\']+)["\']/',
            function($matches) use ($trackingToken) {
                $url = $matches[1];
                $trackedUrl = route('track.email.click', [
                    'token' => $trackingToken,
                    'url' => urlencode($url)
                ]);
                return "href=\"{$trackedUrl}\"";
            },
            $body
        );
        
        // Add unsubscribe link if not present
        if (!str_contains($body, '{{unsubscribe_link}}') && isset($data['unsubscribe_link'])) {
            $unsubscribeHtml = "<div style='text-align:center; font-size:12px; color:#666; margin-top:20px; padding-top:20px; border-top:1px solid #eee;'>
                <p>If you no longer wish to receive these emails, please <a href='{$data['unsubscribe_link']}' style='color:#666;'>unsubscribe</a>.</p>
            </div>";
            $body = str_replace('</body>', "{$unsubscribeHtml}</body>", $body);
        }
        
        return [
            'subject' => $subject,
            'body' => $body,
            'tracking_token' => $trackingToken,
        ];
    }

    public function incrementUsage(bool $wasSuccessful = false, bool $gotReply = false)
    {
        $this->usage_count++;

        if ($wasSuccessful) {
            $currentSuccess = ($this->success_rate / 100) * ($this->usage_count - 1);
            $this->success_rate = min(
                100,
                (($currentSuccess + 1) / $this->usage_count) * 100
            );
        }

        if ($gotReply) {
            $currentReply = ($this->reply_rate / 100) * ($this->usage_count - 1);
            $this->reply_rate = min(
                100,
                (($currentReply + 1) / $this->usage_count) * 100
            );
        }

        $this->save();
    }


    public function getPerformanceColor(): string
    {
        if ($this->reply_rate >= 20) return 'success';
        if ($this->reply_rate >= 10) return 'warning';
        return 'danger';
    }
}