<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Authenticatable
{
    use  HasFactory, Notifiable, HasRoles, LogsActivity;

    protected $fillable = [
        'name',
        'email',
        'password',
        'email_verified_at',
        'timezone',
        'language',
        'settings',
        'last_login_at',
        'last_login_ip',
        'is_active',
        'profile_image',
        'description',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'settings' => 'array',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relationships
    public function campaigns()
    {
        return $this->hasMany(Campaign::class);
    }

    public function emailTemplates()
    {
        return $this->hasMany(EmailTemplate::class);
    }

    public function gmailAccounts()
    {
        return $this->hasMany(GmailAccount::class);
    }

    public function apiTokens()
    {
        return $this->hasMany(ApiToken::class);
    }

    // Methods
    public function canSendEmails(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $dailyLimit = $this->settings['daily_email_limit'] ?? config('mailing.daily_limit', 500);
        $sentToday = SentEmail::where('user_id', $this->id)
            ->whereDate('created_at', today())
            ->count();

        return $sentToday < $dailyLimit;
    }

    public function getRemainingDailyLimit(): int
    {
        $dailyLimit = $this->settings['daily_email_limit'] ?? config('mailing.daily_limit', 500);
        $sentToday = SentEmail::where('user_id', $this->id)
            ->whereDate('created_at', today())
            ->count();

        return max(0, $dailyLimit - $sentToday);
    }

    public function adminlte_image()    {
        return $this->profile_image ? asset('storage/' . $this->profile_image) : asset('default-profile.png');
    }

    public function adminlte_desc(){
        return $this->description ?? 'No description available';
    }
}
