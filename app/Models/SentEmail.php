<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SentEmail extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'uuid',
        'user_id',
        'campaign_id',
        'blogger_id',
        'gmail_account_id',
        'template_id',
        'message_id',
        'thread_id',
        'tracking_token',
        'subject',
        'content',
        'type',
        'status',
        'scheduled_for',
        'sent_at',
        'delivered_at',
        'opened_at',
        'clicked_at',
        'replied_at',
        'bounced_at',
        'open_count',
        'click_count',
        'tracking_data',
        'engagement_data',
        'error_message',
        'attempt_count',
    ];

    protected $casts = [
        'tracking_data' => 'array',
        'engagement_data' => 'array',
        'scheduled_for' => 'datetime',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'opened_at' => 'datetime',
        'clicked_at' => 'datetime',
        'replied_at' => 'datetime',
        'bounced_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($email) {
            $email->uuid = \Str::uuid();
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'subject'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function blogger()
    {
        return $this->belongsTo(Blogger::class);
    }

    public function gmailAccount()
    {
        return $this->belongsTo(GmailAccount::class);
    }

    public function template()
    {
        return $this->belongsTo(EmailTemplate::class);
    }

    public function priceQuote()
    {
        return $this->hasOne(PriceQuote::class);
    }

    public function followups()
    {
        return $this->hasMany(FollowupSchedule::class);
    }

    // Scopes
    public function scopeDelivered($query)
    {
        return $query->whereIn('status', ['delivered', 'opened', 'clicked', 'replied']);
    }

    public function scopeOpened($query)
    {
        return $query->whereNotNull('opened_at');
    }

    public function scopeClicked($query)
    {
        return $query->whereNotNull('clicked_at');
    }

    public function scopeReplied($query)
    {
        return $query->whereNotNull('replied_at');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeBounced($query)
    {
        return $query->where('status', 'bounced');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    public function scopeByCampaign($query, $campaignId)
    {
        return $query->where('campaign_id', $campaignId);
    }

    // Methods
    public function markAsSent(string $messageId = null, string $threadId = null)
    {
        $this->status = 'sent';
        $this->sent_at = now();
        $this->message_id = $messageId;
        $this->thread_id = $threadId;
        $this->save();
        
        // Update blogger last contacted
        $this->blogger->last_contacted = now();
        $this->blogger->contact_count++;
        $this->blogger->save();
        
        // Update campaign stats
        $this->campaign->updateStats();
        
        // Update template usage
        if ($this->template) {
            $this->template->incrementUsage(true, false);
        }
    }

    public function markAsDelivered()
    {
        $this->status = 'delivered';
        $this->delivered_at = now();
        $this->save();
    }

    public function markAsOpened()
    {
        if (!$this->opened_at) {
            $this->status = 'opened';
            $this->opened_at = now();
            $this->open_count++;
            $this->save();
            
            $this->campaign->updateStats();
        }
    }

    public function markAsClicked()
    {
        if (!$this->clicked_at) {
            $this->status = 'clicked';
            $this->clicked_at = now();
            $this->click_count++;
            $this->save();
            
            $this->campaign->updateStats();
        }
    }

    public function markAsReplied()
    {
        if (!$this->replied_at) {
            $this->status = 'replied';
            $this->replied_at = now();
            $this->save();
            
            // Update blogger reply stats
            $this->blogger->reply_count++;
            $this->blogger->updateReplyStats();
            
            $this->campaign->updateStats();
            
            // Update template if replied
            if ($this->template) {
                $this->template->incrementUsage(true, true);
            }
        }
    }

    public function markAsFailed(string $error)
    {
        $this->status = 'failed';
        $this->error_message = $error;
        $this->attempt_count++;
        $this->save();
        
        // Update Gmail account stats
        $this->gmailAccount->incrementSentCount(false);
    }

    public function markAsBounced()
    {
        $this->status = 'bounced';
        $this->bounced_at = now();
        $this->save();
        
        // Update blogger status
        $this->blogger->status = 'unresponsive';
        $this->blogger->save();
        
        // Add to blacklist
        Blacklist::create([
            'email' => $this->blogger->email,
            'domain' => parse_url($this->blogger->website, PHP_URL_HOST),
            'type' => 'bounce',
            'reason' => 'Email bounced',
        ]);
    }

    public function getReplyTime(): ?int
    {
        if (!$this->sent_at || !$this->replied_at) {
            return null;
        }
        
        return $this->sent_at->diffInHours($this->replied_at);
    }

    public function getEngagementScore(): float
    {
        $score = 0;
        
        if ($this->opened_at) $score += 30;
        if ($this->clicked_at) $score += 50;
        if ($this->replied_at) $score += 100;
        
        // Bonus for quick replies
        if ($this->replied_at && $this->getReplyTime() < 24) {
            $score += 20;
        }
        
        return min(100, $score);
    }

    public function shouldSendFollowup(): bool
    {
        // Don't send followup if already replied
        if ($this->replied_at) return false;
        
        // Check if enough time has passed since last email
        $daysSinceLastEmail = 0;
        
        switch ($this->type) {
            case 'initial':
                $daysSinceLastEmail = 3;
                break;
            case 'followup_1':
                $daysSinceLastEmail = 5;
                break;
            case 'followup_2':
                $daysSinceLastEmail = 7;
                break;
            default:
                return false;
        }
        
        return $this->sent_at->diffInDays(now()) >= $daysSinceLastEmail;
    }

    public function getNextFollowupType(): ?string
    {
        switch ($this->type) {
            case 'initial': return 'followup_1';
            case 'followup_1': return 'followup_2';
            case 'followup_2': return 'followup_3';
            default: return null;
        }
    }
}