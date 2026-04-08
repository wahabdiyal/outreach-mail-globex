<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Blogger extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'name',
        'email',
        'website',
        'website_hash',
        'domain_rating',
        'monthly_traffic',
        'niche',
        'country',
        'language',
        'contact_info',
        'social_links',
        'guest_posting_price',
        'link_insertion_price',
        'press_release_price',
        'currency',
        'status',
        'email_quality_score',
        'last_contacted',
        'contact_count',
        'reply_count',
        'reply_rate',
        'notes',
        'metadata',
    ];

    protected $casts = [
        'contact_info' => 'array',
        'social_links' => 'array',
        'metadata' => 'array',
        'last_contacted' => 'datetime',
        'guest_posting_price' => 'decimal:2',
        'link_insertion_price' => 'decimal:2',
        'press_release_price' => 'decimal:2',
        'reply_rate' => 'decimal:2',
    ];

    protected $dates = ['last_contacted'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'status', 'guest_posting_price', 'link_insertion_price', 'press_release_price'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function sentEmails()
    {
        return $this->hasMany(SentEmail::class);
    }

    public function priceQuotes()
    {
        return $this->hasMany(PriceQuote::class);
    }

    public function campaigns()
    {
        return $this->belongsToMany(Campaign::class, 'campaign_blogger')
            ->withPivot(['status', 'sent_at', 'replied_at'])
            ->withTimestamps();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeNeverContacted($query)
    {
        return $query->whereNull('last_contacted');
    }

    public function scopeContactedBefore($query, $days)
    {
        return $query->where('last_contacted', '<', now()->subDays($days));
    }

    public function scopeHasDomainRatingBetween($query, $min, $max)
    {
        return $query->whereBetween('domain_rating', [$min, $max]);
    }

    public function scopeHasTrafficBetween($query, $min, $max)
    {
        return $query->whereBetween('monthly_traffic', [$min, $max]);
    }

    public function scopeByNiche($query, $niche)
    {
        return $query->where('niche', $niche);
    }

    // Methods
    public function updateReplyStats()
    {
        $this->reply_count = $this->sentEmails()->whereNotNull('replied_at')->count();
        $this->contact_count = $this->sentEmails()->count();
        
        if ($this->contact_count > 0) {
            $this->reply_rate = ($this->reply_count / $this->contact_count) * 100;
        }
        
        $this->save();
    }

    public function getLastReply()
    {
        return $this->sentEmails()
            ->whereNotNull('replied_at')
            ->latest('replied_at')
            ->first();
    }

    public function shouldContactAgain($minDays = 30): bool
    {
        if (!$this->last_contacted) {
            return true;
        }

        return $this->last_contacted->diffInDays(now()) >= $minDays;
    }

    public function getEmailQualityColor(): string
    {
        if ($this->email_quality_score >= 80) return 'success';
        if ($this->email_quality_score >= 60) return 'warning';
        return 'danger';
    }
}