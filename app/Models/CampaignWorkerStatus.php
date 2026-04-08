<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CampaignWorkerStatus extends Model
{
    use HasFactory;

    const TYPE_QUEUE = 'queue';
    const TYPE_SENDER = 'sender';
    const TYPE_LISTENER = 'listener';
    const TYPE_RETRY = 'retry';
    const TYPE_LOGGER = 'logger';
    const TYPE_ORCHESTRATOR = 'orchestrator';

    const STATUS_STARTING = 'starting';
    const STATUS_RUNNING = 'running';
    const STATUS_IDLE = 'idle';
    const STATUS_BUSY = 'busy';
    const STATUS_PAUSED = 'paused';
    const STATUS_STOPPING = 'stopping';
    const STATUS_STOPPED = 'stopped';
    const STATUS_FAILED = 'failed';
    const STATUS_DEAD = 'dead';

    protected $fillable = [
        'campaign_id',
        'worker_uuid',
        'worker_type',
        'worker_name',
        'queue_name',
        'process_id',
        'status',
        'last_heartbeat_at',
        'last_activity_at',
        'heartbeat_interval_seconds',
        'missed_heartbeats',
        'is_healthy',
        'jobs_processed',
        'jobs_failed',
        'jobs_retried',
        'average_processing_time_ms',
        'memory_usage_mb',
        'cpu_usage_percent',
        'current_job_id',
        'current_job_type',
        'current_job_started_at',
        'last_error',
        'last_error_at',
        'consecutive_errors',
        'capabilities',
        'configuration',
        'metadata',
    ];

    protected $casts = [
        'last_heartbeat_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'current_job_started_at' => 'datetime',
        'last_error_at' => 'datetime',
        'is_healthy' => 'boolean',
        'capabilities' => 'array',
        'configuration' => 'array',
        'metadata' => 'array',
        'average_processing_time_ms' => 'decimal:2',
        'memory_usage_mb' => 'decimal:2',
        'cpu_usage_percent' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($status) {
            $status->worker_uuid = $status->worker_uuid ?? Str::uuid();
        });
    }

    // Relationships
    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    // Scopes
    public function scopeForCampaign($query, $campaignId)
    {
        return $query->where('campaign_id', $campaignId);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('worker_type', $type);
    }

    public function scopeHealthy($query)
    {
        return $query->where('is_healthy', true);
    }

    public function scopeUnhealthy($query)
    {
        return $query->where('is_healthy', false);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            self::STATUS_STARTING,
            self::STATUS_RUNNING,
            self::STATUS_IDLE,
            self::STATUS_BUSY,
        ]);
    }

    public function scopeDead($query)
    {
        return $query->where('status', self::STATUS_DEAD);
    }

    public function scopeStale($query, int $seconds = 90)
    {
        return $query->where('last_heartbeat_at', '<', now()->subSeconds($seconds));
    }

    // Status checks
    public function isRunning(): bool
    {
        return in_array($this->status, [
            self::STATUS_RUNNING,
            self::STATUS_IDLE,
            self::STATUS_BUSY,
        ]);
    }

    public function isBusy(): bool
    {
        return $this->status === self::STATUS_BUSY;
    }

    public function isDead(): bool
    {
        return $this->status === self::STATUS_DEAD;
    }

    public function isHealthy(): bool
    {
        return $this->is_healthy && $this->isRunning();
    }

    public function getUptimeSeconds(): int
    {
        if (!$this->created_at) {
            return 0;
        }
        return $this->created_at->diffInSeconds(now());
    }

    public function getSuccessRate(): float
    {
        $total = $this->jobs_processed + $this->jobs_failed;
        if ($total === 0) {
            return 100;
        }
        return round(($this->jobs_processed / $total) * 100, 2);
    }

    // Heartbeat
    public function heartbeat(): self
    {
        $this->last_heartbeat_at = now();
        $this->missed_heartbeats = 0;
        $this->is_healthy = true;
        $this->memory_usage_mb = memory_get_usage(true) / 1024 / 1024;
        $this->save();

        return $this;
    }

    public function recordMissedHeartbeat(): self
    {
        $this->missed_heartbeats++;

        if ($this->missed_heartbeats >= 3) {
            $this->is_healthy = false;
        }

        if ($this->missed_heartbeats >= 5) {
            $this->status = self::STATUS_DEAD;
        }

        $this->save();

        return $this;
    }

    // Status transitions
    public function markAsStarting(): self
    {
        $this->status = self::STATUS_STARTING;
        $this->save();

        return $this;
    }

    public function markAsRunning(): self
    {
        $this->status = self::STATUS_RUNNING;
        $this->last_activity_at = now();
        $this->save();

        return $this;
    }

    public function markAsIdle(): self
    {
        $this->status = self::STATUS_IDLE;
        $this->current_job_id = null;
        $this->current_job_type = null;
        $this->current_job_started_at = null;
        $this->save();

        return $this;
    }

    public function markAsBusy(string $jobId, string $jobType): self
    {
        $this->status = self::STATUS_BUSY;
        $this->current_job_id = $jobId;
        $this->current_job_type = $jobType;
        $this->current_job_started_at = now();
        $this->last_activity_at = now();
        $this->save();

        return $this;
    }

    public function markAsPaused(): self
    {
        $this->status = self::STATUS_PAUSED;
        $this->save();

        return $this;
    }

    public function markAsStopping(): self
    {
        $this->status = self::STATUS_STOPPING;
        $this->save();

        return $this;
    }

    public function markAsStopped(): self
    {
        $this->status = self::STATUS_STOPPED;
        $this->current_job_id = null;
        $this->current_job_type = null;
        $this->current_job_started_at = null;
        $this->save();

        return $this;
    }

    public function markAsFailed(string $error): self
    {
        $this->status = self::STATUS_FAILED;
        $this->is_healthy = false;
        $this->last_error = $error;
        $this->last_error_at = now();
        $this->consecutive_errors++;
        $this->save();

        return $this;
    }

    // Job tracking
    public function recordJobProcessed(float $processingTimeMs): self
    {
        $this->jobs_processed++;
        $this->consecutive_errors = 0;

        // Update average processing time
        $totalJobs = $this->jobs_processed + $this->jobs_failed;
        $this->average_processing_time_ms =
            (($this->average_processing_time_ms * ($totalJobs - 1)) + $processingTimeMs) / $totalJobs;

        $this->last_activity_at = now();
        $this->save();

        return $this;
    }

    public function recordJobFailed(string $error = null): self
    {
        $this->jobs_failed++;
        $this->consecutive_errors++;

        if ($error) {
            $this->last_error = $error;
            $this->last_error_at = now();
        }

        $this->last_activity_at = now();
        $this->save();

        return $this;
    }

    public function recordJobRetried(): self
    {
        $this->jobs_retried++;
        $this->last_activity_at = now();
        $this->save();

        return $this;
    }

    // Factory methods
    public static function createForCampaign(
        Campaign $campaign,
        string $workerType,
        string $workerName,
        string $queueName = null
    ): self {
        return self::create([
            'campaign_id' => $campaign->id,
            'worker_type' => $workerType,
            'worker_name' => $workerName,
            'queue_name' => $queueName,
            'process_id' => getmypid(),
            'status' => self::STATUS_STARTING,
            'last_heartbeat_at' => now(),
            'last_activity_at' => now(),
        ]);
    }

    public static function getHealthyWorkersForCampaign(Campaign $campaign, string $type = null): \Illuminate\Database\Eloquent\Collection
    {
        $query = self::forCampaign($campaign->id)->healthy()->active();

        if ($type) {
            $query->ofType($type);
        }

        return $query->get();
    }

    public static function checkAndMarkDeadWorkers(): int
    {
        $staleWorkers = self::stale(90)->active()->get();
        $count = 0;

        foreach ($staleWorkers as $worker) {
            $worker->recordMissedHeartbeat();
            $count++;
        }

        return $count;
    }
}
