<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class GmailAccount extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'email',
        'label',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'daily_sent',
        'daily_limit',
        'total_sent',
        'successful_sends',
        'failed_sends',
        'success_rate',
        'is_active',
        'is_verified',
        'last_used_at',
        'verified_at',
        'settings',
        'statistics',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'last_used_at' => 'datetime',
        'verified_at' => 'datetime',
        'settings' => 'array',
        'statistics' => 'array',
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
        'success_rate' => 'decimal:2',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['email', 'is_active', 'daily_sent', 'daily_limit'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sentEmails()
    {
        return $this->hasMany(SentEmail::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)
            ->where('is_verified', true)
            ->whereColumn('daily_sent', '<', 'daily_limit');
    }

    public function scopeNeedsTokenRefresh($query)
    {
        return $query->where('is_active', true)
            ->where('token_expires_at', '<', now()->addMinutes(5));
    }

    // Methods
    public function canSendEmail(): bool
    {
        return $this->is_active 
            && $this->is_verified 
            && $this->daily_sent < $this->daily_limit;
    }

    public function incrementSentCount(bool $success = true)
    {
        $this->daily_sent++;
        $this->total_sent++;
        
        if ($success) {
            $this->successful_sends++;
        } else {
            $this->failed_sends++;
        }
        
        $this->success_rate = $this->total_sent > 0 
            ? ($this->successful_sends / $this->total_sent) * 100 
            : 0;
            
        $this->last_used_at = now();
        $this->save();
    }

    public function resetDailyCounter()
    {
        $this->daily_sent = 0;
        $this->save();
    }

    public function getRemainingDailyLimit(): int
    {
        return max(0, $this->daily_limit - $this->daily_sent);
    }

    public function updateToken(array $token)
    {
        $this->access_token = json_encode($token);
        
        if (isset($token['refresh_token'])) {
            $this->refresh_token = $token['refresh_token'];
        }
        
        if (isset($token['expires_in'])) {
            $this->token_expires_at = now()->addSeconds($token['expires_in']);
        }
        
        $this->save();
    }

    public function markAsVerified()
    {
        $this->is_verified = true;
        $this->verified_at = now();
        $this->save();
    }

    public function getHealthStatus(): string
    {
        if (!$this->is_active) return 'inactive';
        if (!$this->is_verified) return 'unverified';
        if ($this->daily_sent >= $this->daily_limit) return 'limit_reached';
        if ($this->token_expires_at && $this->token_expires_at < now()->addHours(1)) return 'token_expiring';
        if ($this->success_rate < 80) return 'poor_performance';
        return 'healthy';
    }
}
