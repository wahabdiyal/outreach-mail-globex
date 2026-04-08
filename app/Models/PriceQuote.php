<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PriceQuote extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'blogger_id',
        'campaign_id',
        'sent_email_id',
        'guest_posting_price',
        'link_insertion_price',
        'press_release_price',
        'currency',
        'converted_price_usd',
        'intent',
        'confidence',
        'original_message',
        'analysis_raw',
        'extracted_data',
        'is_verified',
        'is_negotiated',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'analysis_raw' => 'array',
        'extracted_data' => 'array',
        'verified_at' => 'datetime',
        'guest_posting_price' => 'decimal:2',
        'link_insertion_price' => 'decimal:2',
        'press_release_price' => 'decimal:2',
        'converted_price_usd' => 'decimal:2',
        'is_verified' => 'boolean',
        'is_negotiated' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['intent', 'confidence', 'guest_posting_price', 'is_verified'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function blogger()
    {
        return $this->belongsTo(Blogger::class);
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function sentEmail()
    {
        return $this->belongsTo(SentEmail::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Scopes
    public function scopePriceShared($query)
    {
        return $query->where('intent', 'price_shared');
    }

    public function scopeHighConfidence($query)
    {
        return $query->where('confidence', 'high');
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeUnverified($query)
    {
        return $query->where('is_verified', false);
    }

    public function scopeByIntent($query, $intent)
    {
        return $query->where('intent', $intent);
    }

    // Methods
    public function convertToUSD()
    {
        $currencyRates = [
            'USD' => 1,
            'EUR' => 1.10,
            'GBP' => 1.27,
            'INR' => 0.012,
            'AUD' => 0.66,
            'CAD' => 0.74,
        ];
        
        $rate = $currencyRates[strtoupper($this->currency)] ?? 1;
        
        if ($this->guest_posting_price) {
            $this->converted_price_usd = round($this->guest_posting_price * $rate, 2);
        }
        
        $this->save();
    }

    public function verify(User $user)
    {
        $this->is_verified = true;
        $this->verified_at = now();
        $this->verified_by = $user->id;
        $this->save();
        
        // Update blogger prices
        $blogger = $this->blogger;
        
        if ($this->guest_posting_price > 0) {
            $blogger->guest_posting_price = $this->guest_posting_price;
            $blogger->currency = $this->currency;
        }
        
        if ($this->link_insertion_price > 0) {
            $blogger->link_insertion_price = $this->link_insertion_price;
        }
        
        if ($this->press_release_price > 0) {
            $blogger->press_release_price = $this->press_release_price;
        }
        
        $blogger->save();
        
        activity()
            ->causedBy($user)
            ->performedOn($this)
            ->log('verified_price_quote');
    }

    public function markAsNegotiated()
    {
        $this->is_negotiated = true;
        $this->save();
    }

    public function getPriceForService($service): ?float
    {
        return match($service) {
            'guest_posting' => $this->guest_posting_price,
            'link_insertion' => $this->link_insertion_price,
            'press_releases' => $this->press_release_price,
            default => null,
        };
    }

    public function getIntentColor(): string
    {
        return match($this->intent) {
            'price_shared', 'accepted' => 'success',
            'negotiate', 'asks_for_offer' => 'warning',
            'rejected' => 'danger',
            default => 'secondary',
        };
    }

    public function getConfidenceIcon(): string
    {
        return match($this->confidence) {
            'high' => 'check-circle',
            'medium' => 'exclamation-circle',
            'low' => 'question-circle',
            default => 'info-circle',
        };
    }

    public function shouldFollowUp(): bool
    {
        return in_array($this->intent, ['asks_for_offer', 'negotiate', 'unclear']) 
            && $this->confidence !== 'low';
    }
}