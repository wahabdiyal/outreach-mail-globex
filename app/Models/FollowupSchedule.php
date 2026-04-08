<?php 

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FollowupSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'sent_email_id',
        'template_id',
        'sequence_number',
        'days_after_previous',
        'trigger',
        'trigger_conditions',
        'scheduled_for',
        'sent_at',
        'status',
        'performance_data',
    ];

    protected $casts = [
        'trigger_conditions' => 'array',
        'performance_data' => 'array',
        'scheduled_for' => 'datetime',
        'sent_at' => 'datetime',
    ];

    // Relationships
    public function sentEmail()
    {
        return $this->belongsTo(SentEmail::class);
    }

    public function template()
    {
        return $this->belongsTo(EmailTemplate::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'scheduled')
            ->where('scheduled_for', '<=', now());
    }

    public function scopeDueForSending($query)
    {
        return $query->where('status', 'scheduled')
            ->where('scheduled_for', '<=', now());
    }

    // Methods
    public function markAsSent()
    {
        $this->status = 'sent';
        $this->sent_at = now();
        $this->save();
    }

    public function markAsCancelled()
    {
        $this->status = 'cancelled';
        $this->save();
    }

    public function shouldSend(): bool
    {
        if ($this->status !== 'scheduled') {
            return false;
        }

        if ($this->scheduled_for > now()) {
            return false;
        }

        // Check trigger conditions
        $sentEmail = $this->sentEmail;
        
        switch ($this->trigger) {
            case 'no_reply':
                return !$sentEmail->replied_at;
            case 'opened':
                return $sentEmail->opened_at && !$sentEmail->replied_at;
            case 'clicked':
                return $sentEmail->clicked_at && !$sentEmail->replied_at;
            case 'specific_response':
                // Check if response matches conditions
                if (!$sentEmail->priceQuote) return false;
                return $this->checkResponseConditions($sentEmail->priceQuote);
            default:
                return true;
        }
    }

    private function checkResponseConditions(PriceQuote $quote): bool
    {
        $conditions = $this->trigger_conditions ?? [];
        
        foreach ($conditions as $condition) {
            switch ($condition['field']) {
                case 'intent':
                    if ($quote->intent !== $condition['value']) return false;
                    break;
                case 'confidence':
                    if ($quote->confidence !== $condition['value']) return false;
                    break;
                case 'price_greater_than':
                    if ($quote->guest_posting_price <= $condition['value']) return false;
                    break;
                case 'price_less_than':
                    if ($quote->guest_posting_price >= $condition['value']) return false;
                    break;
            }
        }
        
        return true;
    }
}