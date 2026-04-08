<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Blacklist extends Model
{
    use HasFactory;

    protected $table = 'blacklist';
    
    protected $fillable = [
        'email',
        'website',
        'domain',
        'ip_address',
        'type',
        'reason',
        'metadata',
        'expires_at',
        'added_by',
    ];

    protected $casts = [
        'metadata' => 'array',
        'expires_at' => 'datetime',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where(function($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    public function scopeEmail($query, $email)
    {
        return $query->where('email', $email);
    }

    public function scopeDomain($query, $domain)
    {
        return $query->where('domain', $domain);
    }

    // Methods
    public function isActive(): bool
    {
        return !$this->expires_at || $this->expires_at > now();
    }

    public static function isBlacklisted(string $email, string $domain = null): bool
    {
        return self::active()
            ->where(function($query) use ($email, $domain) {
                $query->where('email', $email);
                
                if ($domain) {
                    $query->orWhere('domain', $domain);
                }
            })
            ->exists();
    }
}