<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CampaignCheckpoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'campaign_id',
        'checkpoint_uuid',
        'total_bloggers',
        'processed_bloggers',
        'pending_bloggers',
        'failed_bloggers',
        'skipped_bloggers',
        'last_processed_blogger_id',
        'current_batch_number',
        'total_batches',
        'emails_queued',
        'emails_sent',
        'emails_failed',
        'emails_retrying',
        'state',
        'last_error',
        'consecutive_failures',
        'total_failures',
        'started_at',
        'paused_at',
        'resumed_at',
        'completed_at',
        'total_runtime_seconds',
        'processed_blogger_ids',
        'failed_blogger_ids',
        'batch_progress',
        'worker_states',
        'metadata',
    ];

    protected $casts = [
        'processed_blogger_ids' => 'array',
        'failed_blogger_ids' => 'array',
        'batch_progress' => 'array',
        'worker_states' => 'array',
        'metadata' => 'array',
        'started_at' => 'datetime',
        'paused_at' => 'datetime',
        'resumed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($checkpoint) {
            $checkpoint->checkpoint_uuid = $checkpoint->checkpoint_uuid ?? Str::uuid();
        });
    }

    // Relationships
    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function workerStatuses()
    {
        return $this->hasMany(CampaignWorkerStatus::class, 'campaign_id', 'campaign_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->whereIn('state', ['initialized', 'running', 'resuming']);
    }

    public function scopeForCampaign($query, $campaignId)
    {
        return $query->where('campaign_id', $campaignId);
    }

    public function scopeLatest($query)
    {
        return $query->orderByDesc('created_at');
    }

    // State methods
    public function isRunning(): bool
    {
        return in_array($this->state, ['running', 'resuming']);
    }

    public function isPaused(): bool
    {
        return $this->state === 'paused';
    }

    public function isCompleted(): bool
    {
        return $this->state === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->state === 'failed';
    }

    public function canResume(): bool
    {
        return in_array($this->state, ['paused', 'failed']) &&
               $this->processed_bloggers < $this->total_bloggers;
    }

    // Progress methods
    public function getProgressPercentage(): float
    {
        if ($this->total_bloggers === 0) {
            return 0;
        }
        return round(($this->processed_bloggers / $this->total_bloggers) * 100, 2);
    }

    public function getRemainingBloggers(): int
    {
        return max(0, $this->total_bloggers - $this->processed_bloggers - $this->failed_bloggers - $this->skipped_bloggers);
    }

    public function getEstimatedTimeRemaining(): ?int
    {
        if ($this->processed_bloggers === 0 || $this->total_runtime_seconds === 0) {
            return null;
        }

        $avgTimePerBlogger = $this->total_runtime_seconds / $this->processed_bloggers;
        $remaining = $this->getRemainingBloggers();

        return (int) ($avgTimePerBlogger * $remaining);
    }

    // State transitions
    public function markAsRunning(): self
    {
        $this->state = 'running';
        $this->started_at = $this->started_at ?? now();
        $this->save();

        return $this;
    }

    public function markAsPaused(): self
    {
        $this->state = 'paused';
        $this->paused_at = now();
        $this->updateRuntime();
        $this->save();

        return $this;
    }

    public function markAsResuming(): self
    {
        $this->state = 'resuming';
        $this->resumed_at = now();
        $this->save();

        return $this;
    }

    public function markAsCompleted(): self
    {
        $this->state = 'completed';
        $this->completed_at = now();
        $this->updateRuntime();
        $this->save();

        return $this;
    }

    public function markAsFailed(string $error = null): self
    {
        $this->state = 'failed';
        $this->last_error = $error;
        $this->total_failures++;
        $this->consecutive_failures++;
        $this->updateRuntime();
        $this->save();

        return $this;
    }

    public function markAsCancelled(): self
    {
        $this->state = 'cancelled';
        $this->updateRuntime();
        $this->save();

        return $this;
    }

    // Progress tracking
    public function recordBloggerProcessed(int $bloggerId, bool $success = true): self
    {
        $processedIds = $this->processed_blogger_ids ?? [];
        $failedIds = $this->failed_blogger_ids ?? [];

        if ($success) {
            $processedIds[] = $bloggerId;
            $this->processed_bloggers++;
            $this->consecutive_failures = 0;
        } else {
            $failedIds[] = $bloggerId;
            $this->failed_bloggers++;
            $this->consecutive_failures++;
            $this->total_failures++;
        }

        $this->processed_blogger_ids = array_unique($processedIds);
        $this->failed_blogger_ids = array_unique($failedIds);
        $this->last_processed_blogger_id = $bloggerId;
        $this->pending_bloggers = max(0, $this->pending_bloggers - 1);

        $this->save();

        return $this;
    }

    public function recordBloggerSkipped(int $bloggerId): self
    {
        $this->skipped_bloggers++;
        $this->pending_bloggers = max(0, $this->pending_bloggers - 1);
        $this->save();

        return $this;
    }

    public function recordEmailQueued(): self
    {
        $this->emails_queued++;
        $this->save();

        return $this;
    }

    public function recordEmailSent(): self
    {
        $this->emails_sent++;
        $this->emails_queued = max(0, $this->emails_queued - 1);
        $this->save();

        return $this;
    }

    public function recordEmailFailed(): self
    {
        $this->emails_failed++;
        $this->emails_queued = max(0, $this->emails_queued - 1);
        $this->save();

        return $this;
    }

    public function recordEmailRetrying(): self
    {
        $this->emails_retrying++;
        $this->save();

        return $this;
    }

    public function updateBatchProgress(int $batchNumber, string $status, array $data = []): self
    {
        $progress = $this->batch_progress ?? [];
        $progress[$batchNumber] = array_merge([
            'status' => $status,
            'updated_at' => now()->toIso8601String(),
        ], $data);

        $this->batch_progress = $progress;
        $this->current_batch_number = $batchNumber;
        $this->save();

        return $this;
    }

    public function updateWorkerState(string $workerType, array $state): self
    {
        $workerStates = $this->worker_states ?? [];
        $workerStates[$workerType] = array_merge($state, [
            'updated_at' => now()->toIso8601String(),
        ]);

        $this->worker_states = $workerStates;
        $this->save();

        return $this;
    }

    protected function updateRuntime(): void
    {
        if ($this->started_at) {
            $endTime = $this->paused_at ?? $this->completed_at ?? now();
            $this->total_runtime_seconds = $this->started_at->diffInSeconds($endTime);
        }
    }

    // Factory method
    public static function createForCampaign(Campaign $campaign, int $totalBloggers): self
    {
        return self::create([
            'campaign_id' => $campaign->id,
            'total_bloggers' => $totalBloggers,
            'pending_bloggers' => $totalBloggers,
            'state' => 'initialized',
        ]);
    }

    // Get the latest active checkpoint for a campaign
    public static function getActiveForCampaign(Campaign $campaign): ?self
    {
        return self::forCampaign($campaign->id)
            ->active()
            ->latest()
            ->first();
    }
}
