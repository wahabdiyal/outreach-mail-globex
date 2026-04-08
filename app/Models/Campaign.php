<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Campaign extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'uuid',
        'user_id',
        'name',
        'slug',
        'type',
        'description',
        'primary_template_id',
        'followup_template_id',
        'target_count',
        'sent_count',
        'delivered_count',
        'opened_count',
        'clicked_count',
        'replied_count',
        'positive_reply_count',
        'negative_reply_count',
        'price_shared_count',
        'conversion_rate',
        'average_price',
        'filters',
        'settings',
        'scheduled_for',
        'started_at',
        'completed_at',
        'status',
        'priority',
        'is_recurring',
        'recurring_pattern',
        'performance_metrics',
    ];

    protected $casts = [
        'filters' => 'array',
        'settings' => 'array',
        'performance_metrics' => 'array',
        'scheduled_for' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'average_price' => 'decimal:2',
        'conversion_rate' => 'decimal:2',
        'is_recurring' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($campaign) {
            $campaign->uuid = \Str::uuid();
            $campaign->slug = \Str::slug($campaign->name);
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'status', 'type', 'target_count'])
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

    public function priceQuotes()
    {
        return $this->hasMany(PriceQuote::class);
    }

    public function primaryTemplate()
    {
        return $this->belongsTo(EmailTemplate::class, 'primary_template_id');
    }

    public function followupTemplate()
    {
        return $this->belongsTo(EmailTemplate::class, 'followup_template_id');
    }

    public function bloggers()
    {
        return $this->belongsToMany(Blogger::class, 'campaign_blogger')
            ->withPivot(['status', 'sent_at', 'replied_at', 'opened_at', 'clicked_at'])
            ->withTimestamps();
    }

    public function checkpoints()
    {
        return $this->hasMany(CampaignCheckpoint::class);
    }

    public function activeCheckpoint()
    {
        return $this->hasOne(CampaignCheckpoint::class)
            ->whereIn('state', ['initialized', 'running', 'resuming', 'paused'])
            ->latest();
    }

    public function workerStatuses()
    {
        return $this->hasMany(CampaignWorkerStatus::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'running');
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Methods
    public function updateStats()
    {
        $this->sent_count = $this->sentEmails()->count();
        $this->delivered_count = $this->sentEmails()->whereIn('status', ['delivered', 'opened', 'clicked', 'replied'])->count();
        $this->opened_count = $this->sentEmails()->whereNotNull('opened_at')->count();
        $this->clicked_count = $this->sentEmails()->whereNotNull('clicked_at')->count();
        $this->replied_count = $this->sentEmails()->whereNotNull('replied_at')->count();
        
        $positiveReplies = $this->priceQuotes()
            ->whereIn('intent', ['price_shared', 'negotiate', 'accepted'])
            ->where('confidence', 'high')
            ->count();
            
        $negativeReplies = $this->priceQuotes()
            ->where('intent', 'rejected')
            ->where('confidence', 'high')
            ->count();
            
        $this->positive_reply_count = $positiveReplies;
        $this->negative_reply_count = $negativeReplies;
        $this->price_shared_count = $this->priceQuotes()->where('intent', 'price_shared')->count();
        
        if ($this->sent_count > 0) {
            $this->conversion_rate = ($this->replied_count / $this->sent_count) * 100;
        }
        
        $averagePrice = $this->priceQuotes()
            ->where('intent', 'price_shared')
            ->where('guest_posting_price', '>', 0)
            ->avg('guest_posting_price');
            
        $this->average_price = $averagePrice ?? 0;
        
        $this->save();
    }

    public function getProgressPercentage(): float
    {
        if ($this->target_count == 0) return 0;
        return min(100, ($this->sent_count / $this->target_count) * 100);
    }

    public function getReplyRate(): float
    {
        if ($this->sent_count == 0) return 0;
        return ($this->replied_count / $this->sent_count) * 100;
    }

    public function getOpenRate(): float
    {
        if ($this->sent_count == 0) return 0;
        return ($this->opened_count / $this->sent_count) * 100;
    }

    public function canSendMore(): bool
    {
        return $this->sent_count < $this->target_count && $this->status === 'running';
    }

    public function markAsCompleted()
    {
        $this->status = 'completed';
        $this->completed_at = now();
        $this->save();
        
        // Update performance metrics
        $this->performance_metrics = [
            'total_duration' => $this->started_at->diffInHours($this->completed_at),
            'average_reply_time' => $this->getAverageReplyTime(),
            'best_performing_template' => $this->getBestPerformingTemplate(),
            'peak_sending_hour' => $this->getPeakSendingHour(),
        ];
        $this->save();
    }

    private function getAverageReplyTime(): ?int
    {
        $repliedEmails = $this->sentEmails()
            ->whereNotNull('replied_at')
            ->whereNotNull('sent_at')
            ->get();
            
        if ($repliedEmails->isEmpty()) return null;
        
        $totalHours = 0;
        foreach ($repliedEmails as $email) {
            $totalHours += $email->sent_at->diffInHours($email->replied_at);
        }
        
        return round($totalHours / $repliedEmails->count());
    }

    private function getBestPerformingTemplate(): ?int
    {
        $bestTemplate = $this->sentEmails()
            ->selectRaw('template_id, COUNT(*) as count, AVG(TIMESTAMPDIFF(HOUR, sent_at, replied_at)) as avg_reply_time')
            ->whereNotNull('replied_at')
            ->groupBy('template_id')
            ->orderBy('avg_reply_time')
            ->first();
            
        return $bestTemplate->template_id ?? null;
    }

    private function getPeakSendingHour(): ?int
    {
        $peakHour = $this->sentEmails()
            ->selectRaw('HOUR(sent_at) as hour, COUNT(*) as count')
            ->whereNotNull('sent_at')
            ->groupBy('hour')
            ->orderByDesc('count')
            ->first();

        return $peakHour->hour ?? null;
    }

    // Checkpoint methods
    public function hasActiveCheckpoint(): bool
    {
        return $this->activeCheckpoint()->exists();
    }

    public function getActiveCheckpoint(): ?CampaignCheckpoint
    {
        return $this->activeCheckpoint;
    }

    public function getCheckpointProgress(): array
    {
        $checkpoint = $this->getActiveCheckpoint();

        if (!$checkpoint) {
            return [
                'has_checkpoint' => false,
                'progress' => 0,
                'state' => $this->status,
            ];
        }

        return [
            'has_checkpoint' => true,
            'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
            'state' => $checkpoint->state,
            'progress' => $checkpoint->getProgressPercentage(),
            'total_bloggers' => $checkpoint->total_bloggers,
            'processed_bloggers' => $checkpoint->processed_bloggers,
            'failed_bloggers' => $checkpoint->failed_bloggers,
            'skipped_bloggers' => $checkpoint->skipped_bloggers,
            'remaining' => $checkpoint->getRemainingBloggers(),
            'emails_queued' => $checkpoint->emails_queued,
            'emails_sent' => $checkpoint->emails_sent,
            'emails_failed' => $checkpoint->emails_failed,
            'runtime_seconds' => $checkpoint->total_runtime_seconds,
            'estimated_remaining' => $checkpoint->getEstimatedTimeRemaining(),
            'can_resume' => $checkpoint->canResume(),
        ];
    }

    public function canLaunch(): bool
    {
        return in_array($this->status, ['draft', 'scheduled']) &&
               $this->primary_template_id &&
               $this->target_count > 0;
    }

    public function canPause(): bool
    {
        return $this->status === 'running';
    }

    public function canResume(): bool
    {
        if ($this->status !== 'paused') {
            return false;
        }

        $checkpoint = $this->getActiveCheckpoint();
        return $checkpoint && $checkpoint->canResume();
    }

    public function launch(): self
    {
        if (!$this->canLaunch()) {
            throw new \RuntimeException('Campaign cannot be launched');
        }

        $this->status = 'running';
        $this->started_at = $this->started_at ?? now();
        $this->save();

        // Dispatch the orchestrator
        \App\Jobs\Workers\CampaignOrchestrator::dispatch($this)
            ->onQueue('campaign-orchestrator');

        activity()
            ->performedOn($this)
            ->log('campaign_launched');

        return $this;
    }

    public function pause(string $reason = null): self
    {
        if (!$this->canPause()) {
            throw new \RuntimeException('Campaign cannot be paused');
        }

        $checkpoint = $this->getActiveCheckpoint();

        if ($checkpoint) {
            app(\App\Services\CampaignCheckpointService::class)->pauseCampaign($checkpoint, $reason);
        } else {
            $this->status = 'paused';
            $this->save();
        }

        activity()
            ->performedOn($this)
            ->withProperties(['reason' => $reason])
            ->log('campaign_paused');

        return $this;
    }

    public function resume(): self
    {
        if (!$this->canResume()) {
            throw new \RuntimeException('Campaign cannot be resumed');
        }

        $checkpoint = $this->getActiveCheckpoint();

        if ($checkpoint) {
            app(\App\Services\CampaignCheckpointService::class)->resumeCampaign($checkpoint);

            // Re-dispatch orchestrator to continue
            \App\Jobs\Workers\CampaignOrchestrator::dispatch($this)
                ->onQueue('campaign-orchestrator');
        }

        activity()
            ->performedOn($this)
            ->log('campaign_resumed');

        return $this;
    }

    public function getHealthyWorkerCount(): int
    {
        return $this->workerStatuses()
            ->where('is_healthy', true)
            ->whereIn('status', ['running', 'idle', 'busy'])
            ->count();
    }

    public function getTotalWorkerCount(): int
    {
        return $this->workerStatuses()
            ->whereIn('status', ['starting', 'running', 'idle', 'busy', 'paused'])
            ->count();
    }

    public function getWorkerStats(): array
    {
        $workers = $this->workerStatuses()->get();

        return [
            'total' => $workers->count(),
            'healthy' => $workers->filter->isHealthy()->count(),
            'by_type' => $workers->groupBy('worker_type')->map->count()->toArray(),
            'by_status' => $workers->groupBy('status')->map->count()->toArray(),
        ];
    }
}