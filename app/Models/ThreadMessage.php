<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ThreadMessage extends Model
{
    use HasFactory;

    // Message types
    const TYPE_JOB_RECEIVED = 'job_received';
    const TYPE_JOB_STARTED = 'job_started';
    const TYPE_JOB_COMPLETE = 'job_complete';
    const TYPE_JOB_FAILED = 'job_failed';
    const TYPE_STATUS_UPDATE = 'status_update';
    const TYPE_CHECKPOINT_CREATED = 'checkpoint_created';
    const TYPE_CHECKPOINT_RESTORED = 'checkpoint_restored';
    const TYPE_RETRY_REQUESTED = 'retry_requested';
    const TYPE_RETRY_SCHEDULED = 'retry_scheduled';
    const TYPE_HEALTH_CHECK = 'health_check';
    const TYPE_HEARTBEAT = 'heartbeat';
    const TYPE_SHUTDOWN_REQUESTED = 'shutdown_requested';
    const TYPE_SHUTDOWN_ACKNOWLEDGED = 'shutdown_acknowledged';
    const TYPE_ERROR = 'error';
    const TYPE_WARNING = 'warning';
    const TYPE_INFO = 'info';

    // Priorities
    const PRIORITY_LOW = 'low';
    const PRIORITY_NORMAL = 'normal';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_CRITICAL = 'critical';

    protected $fillable = [
        'message_uuid',
        'campaign_id',
        'source_worker_type',
        'source_worker_uuid',
        'destination_worker_type',
        'destination_worker_uuid',
        'message_type',
        'priority',
        'payload',
        'is_processed',
        'requires_ack',
        'is_acknowledged',
        'acknowledged_at',
        'acknowledged_by',
        'ttl_seconds',
        'expires_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'is_processed' => 'boolean',
        'requires_ack' => 'boolean',
        'is_acknowledged' => 'boolean',
        'acknowledged_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($message) {
            $message->message_uuid = $message->message_uuid ?? Str::uuid();

            if ($message->ttl_seconds && !$message->expires_at) {
                $message->expires_at = now()->addSeconds($message->ttl_seconds);
            }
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

    public function scopeForWorker($query, string $workerType, string $workerUuid = null)
    {
        $query->where(function ($q) use ($workerType, $workerUuid) {
            $q->where('destination_worker_type', $workerType)
              ->orWhereNull('destination_worker_type'); // Broadcast messages
        });

        if ($workerUuid) {
            $query->where(function ($q) use ($workerUuid) {
                $q->where('destination_worker_uuid', $workerUuid)
                  ->orWhereNull('destination_worker_uuid');
            });
        }

        return $query;
    }

    public function scopeUnprocessed($query)
    {
        return $query->where('is_processed', false);
    }

    public function scopeUnacknowledged($query)
    {
        return $query->where('requires_ack', true)->where('is_acknowledged', false);
    }

    public function scopeNotExpired($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('message_type', $type);
    }

    public function scopeOfPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeCritical($query)
    {
        return $query->where('priority', self::PRIORITY_CRITICAL);
    }

    public function scopeOrderByPriority($query)
    {
        return $query->orderByRaw("FIELD(priority, 'critical', 'high', 'normal', 'low')");
    }

    // Status checks
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isBroadcast(): bool
    {
        return is_null($this->destination_worker_type);
    }

    public function needsAcknowledgment(): bool
    {
        return $this->requires_ack && !$this->is_acknowledged;
    }

    // Actions
    public function markAsProcessed(): self
    {
        $this->is_processed = true;
        $this->save();

        return $this;
    }

    public function acknowledge(string $workerUuid): self
    {
        $this->is_acknowledged = true;
        $this->acknowledged_at = now();
        $this->acknowledged_by = $workerUuid;
        $this->save();

        return $this;
    }

    // Factory methods
    public static function send(
        string $sourceWorkerType,
        string $messageType,
        array $payload = [],
        string $destinationWorkerType = null,
        int $campaignId = null,
        string $sourceWorkerUuid = null,
        string $destinationWorkerUuid = null,
        string $priority = self::PRIORITY_NORMAL,
        bool $requiresAck = false,
        int $ttlSeconds = null
    ): self {
        return self::create([
            'source_worker_type' => $sourceWorkerType,
            'source_worker_uuid' => $sourceWorkerUuid,
            'destination_worker_type' => $destinationWorkerType,
            'destination_worker_uuid' => $destinationWorkerUuid,
            'campaign_id' => $campaignId,
            'message_type' => $messageType,
            'priority' => $priority,
            'payload' => $payload,
            'requires_ack' => $requiresAck,
            'ttl_seconds' => $ttlSeconds,
        ]);
    }

    public static function broadcast(
        string $sourceWorkerType,
        string $messageType,
        array $payload = [],
        int $campaignId = null,
        string $priority = self::PRIORITY_NORMAL
    ): self {
        return self::send(
            $sourceWorkerType,
            $messageType,
            $payload,
            null, // broadcast to all
            $campaignId,
            null,
            null,
            $priority
        );
    }

    public static function getUnprocessedForWorker(
        string $workerType,
        string $workerUuid = null,
        int $campaignId = null,
        int $limit = 100
    ): \Illuminate\Database\Eloquent\Collection {
        $query = self::forWorker($workerType, $workerUuid)
            ->unprocessed()
            ->notExpired()
            ->orderByPriority()
            ->orderBy('created_at');

        if ($campaignId) {
            $query->forCampaign($campaignId);
        }

        return $query->limit($limit)->get();
    }

    public static function cleanupExpired(): int
    {
        return self::where('expires_at', '<', now())
            ->where('is_processed', false)
            ->delete();
    }

    public static function cleanupOld(int $daysOld = 7): int
    {
        return self::where('created_at', '<', now()->subDays($daysOld))
            ->where('is_processed', true)
            ->delete();
    }
}
