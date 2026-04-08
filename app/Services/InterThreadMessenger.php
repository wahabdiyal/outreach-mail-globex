<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignWorkerStatus;
use App\Models\ThreadMessage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

class InterThreadMessenger
{
    protected string $workerType;
    protected ?string $workerUuid = null;
    protected ?int $campaignId = null;

    public function setWorkerContext(string $workerType, string $workerUuid = null, int $campaignId = null): self
    {
        $this->workerType = $workerType;
        $this->workerUuid = $workerUuid;
        $this->campaignId = $campaignId;

        return $this;
    }

    // Send messages
    public function send(
        string $messageType,
        array $payload = [],
        string $destinationWorkerType = null,
        string $destinationWorkerUuid = null,
        string $priority = ThreadMessage::PRIORITY_NORMAL,
        bool $requiresAck = false,
        int $ttlSeconds = null
    ): ThreadMessage {
        return ThreadMessage::send(
            $this->workerType,
            $messageType,
            $payload,
            $destinationWorkerType,
            $this->campaignId,
            $this->workerUuid,
            $destinationWorkerUuid,
            $priority,
            $requiresAck,
            $ttlSeconds
        );
    }

    public function broadcast(
        string $messageType,
        array $payload = [],
        string $priority = ThreadMessage::PRIORITY_NORMAL
    ): ThreadMessage {
        return ThreadMessage::broadcast(
            $this->workerType,
            $messageType,
            $payload,
            $this->campaignId,
            $priority
        );
    }

    // Specific message types
    public function sendJobReceived(string $jobId, string $jobType, array $metadata = []): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_JOB_RECEIVED,
            array_merge(['job_id' => $jobId, 'job_type' => $jobType], $metadata)
        );
    }

    public function sendJobStarted(string $jobId, string $jobType): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_JOB_STARTED,
            ['job_id' => $jobId, 'job_type' => $jobType]
        );
    }

    public function sendJobComplete(string $jobId, string $jobType, array $result = []): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_JOB_COMPLETE,
            array_merge(['job_id' => $jobId, 'job_type' => $jobType], $result)
        );
    }

    public function sendJobFailed(string $jobId, string $jobType, string $error, bool $willRetry = false): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_JOB_FAILED,
            [
                'job_id' => $jobId,
                'job_type' => $jobType,
                'error' => $error,
                'will_retry' => $willRetry,
            ],
            ThreadMessage::PRIORITY_HIGH
        );
    }

    public function sendStatusUpdate(string $status, array $data = []): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_STATUS_UPDATE,
            array_merge(['status' => $status], $data)
        );
    }

    public function requestRetry(string $jobId, string $jobType, int $attemptNumber, int $delaySeconds = 0): ThreadMessage
    {
        return $this->send(
            ThreadMessage::TYPE_RETRY_REQUESTED,
            [
                'job_id' => $jobId,
                'job_type' => $jobType,
                'attempt_number' => $attemptNumber,
                'delay_seconds' => $delaySeconds,
            ],
            CampaignWorkerStatus::TYPE_RETRY,
            null,
            ThreadMessage::PRIORITY_HIGH
        );
    }

    public function sendRetryScheduled(string $jobId, int $scheduledAt): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_RETRY_SCHEDULED,
            [
                'job_id' => $jobId,
                'scheduled_at' => $scheduledAt,
            ]
        );
    }

    public function sendHeartbeat(array $metrics = []): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_HEARTBEAT,
            array_merge([
                'worker_type' => $this->workerType,
                'worker_uuid' => $this->workerUuid,
                'timestamp' => now()->toIso8601String(),
            ], $metrics),
            ThreadMessage::PRIORITY_LOW
        );
    }

    public function sendError(string $error, array $context = []): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_ERROR,
            array_merge(['error' => $error], $context),
            ThreadMessage::PRIORITY_HIGH
        );
    }

    public function sendWarning(string $warning, array $context = []): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_WARNING,
            array_merge(['warning' => $warning], $context)
        );
    }

    public function sendInfo(string $message, array $context = []): ThreadMessage
    {
        return $this->broadcast(
            ThreadMessage::TYPE_INFO,
            array_merge(['message' => $message], $context),
            ThreadMessage::PRIORITY_LOW
        );
    }

    // Broadcast specific events
    public function broadcastCheckpointCreated(int $campaignId, string $checkpointUuid): ThreadMessage
    {
        $this->campaignId = $campaignId;

        return $this->broadcast(
            ThreadMessage::TYPE_CHECKPOINT_CREATED,
            ['checkpoint_uuid' => $checkpointUuid],
            ThreadMessage::PRIORITY_HIGH
        );
    }

    public function broadcastCheckpointRestored(int $campaignId, string $checkpointUuid, array $data = []): ThreadMessage
    {
        $this->campaignId = $campaignId;

        return $this->broadcast(
            ThreadMessage::TYPE_CHECKPOINT_RESTORED,
            array_merge(['checkpoint_uuid' => $checkpointUuid], $data),
            ThreadMessage::PRIORITY_HIGH
        );
    }

    public function broadcastStatusUpdate(int $campaignId, string $status, array $data = []): ThreadMessage
    {
        $this->campaignId = $campaignId;

        return $this->broadcast(
            ThreadMessage::TYPE_STATUS_UPDATE,
            array_merge(['status' => $status], $data)
        );
    }

    public function broadcastShutdownRequest(int $campaignId, string $reason, array $data = []): ThreadMessage
    {
        $this->campaignId = $campaignId;

        return $this->broadcast(
            ThreadMessage::TYPE_SHUTDOWN_REQUESTED,
            array_merge(['reason' => $reason], $data),
            ThreadMessage::PRIORITY_CRITICAL
        );
    }

    // Receive messages
    public function receiveMessages(int $limit = 100): Collection
    {
        return ThreadMessage::getUnprocessedForWorker(
            $this->workerType,
            $this->workerUuid,
            $this->campaignId,
            $limit
        );
    }

    public function receiveMessage(): ?ThreadMessage
    {
        return $this->receiveMessages(1)->first();
    }

    public function receiveCriticalMessages(): Collection
    {
        return ThreadMessage::forWorker($this->workerType, $this->workerUuid)
            ->unprocessed()
            ->notExpired()
            ->critical()
            ->orderBy('created_at')
            ->get();
    }

    public function hasShutdownRequest(): bool
    {
        return ThreadMessage::forWorker($this->workerType, $this->workerUuid)
            ->when($this->campaignId, fn($q) => $q->forCampaign($this->campaignId))
            ->unprocessed()
            ->notExpired()
            ->ofType(ThreadMessage::TYPE_SHUTDOWN_REQUESTED)
            ->exists();
    }

    public function getShutdownRequest(): ?ThreadMessage
    {
        return ThreadMessage::forWorker($this->workerType, $this->workerUuid)
            ->when($this->campaignId, fn($q) => $q->forCampaign($this->campaignId))
            ->unprocessed()
            ->notExpired()
            ->ofType(ThreadMessage::TYPE_SHUTDOWN_REQUESTED)
            ->first();
    }

    // Acknowledge messages
    public function acknowledge(ThreadMessage $message): void
    {
        if ($message->requires_ack && !$message->is_acknowledged) {
            $message->acknowledge($this->workerUuid ?? $this->workerType);
        }
    }

    public function acknowledgeShutdown(): ThreadMessage
    {
        return $this->send(
            ThreadMessage::TYPE_SHUTDOWN_ACKNOWLEDGED,
            [
                'worker_type' => $this->workerType,
                'worker_uuid' => $this->workerUuid,
            ],
            CampaignWorkerStatus::TYPE_ORCHESTRATOR,
            null,
            ThreadMessage::PRIORITY_HIGH
        );
    }

    // Message processing helper
    public function processMessages(callable $handler, int $limit = 100): int
    {
        $messages = $this->receiveMessages($limit);
        $processed = 0;

        foreach ($messages as $message) {
            try {
                $handler($message);
                $message->markAsProcessed();
                $this->acknowledge($message);
                $processed++;
            } catch (\Throwable $e) {
                Log::error("Failed to process message {$message->message_uuid}", [
                    'error' => $e->getMessage(),
                    'message_type' => $message->message_type,
                ]);
            }
        }

        return $processed;
    }

    // Real-time communication using cache as a simple pub/sub
    public function publishToChannel(string $channel, array $data): void
    {
        $key = "channel:{$channel}:" . now()->timestamp;
        Cache::put($key, $data, now()->addMinutes(5));

        // Keep track of channel messages
        $channelIndex = Cache::get("channel:{$channel}:index", []);
        $channelIndex[] = $key;

        // Keep only last 100 messages
        $channelIndex = array_slice($channelIndex, -100);
        Cache::put("channel:{$channel}:index", $channelIndex, now()->addMinutes(30));
    }

    public function subscribeToChannel(string $channel, int $since = 0): array
    {
        $channelIndex = Cache::get("channel:{$channel}:index", []);
        $messages = [];

        foreach ($channelIndex as $key) {
            $timestamp = (int) substr($key, strrpos($key, ':') + 1);
            if ($timestamp > $since) {
                $data = Cache::get($key);
                if ($data) {
                    $messages[] = array_merge($data, ['timestamp' => $timestamp]);
                }
            }
        }

        return $messages;
    }

    // Cleanup
    public function cleanup(): int
    {
        $expired = ThreadMessage::cleanupExpired();
        $old = ThreadMessage::cleanupOld(7);

        return $expired + $old;
    }

    // Stats
    public function getMessageStats(int $campaignId = null): array
    {
        $query = ThreadMessage::query();

        if ($campaignId) {
            $query->forCampaign($campaignId);
        }

        $total = $query->count();
        $unprocessed = (clone $query)->unprocessed()->count();
        $unacknowledged = (clone $query)->unacknowledged()->count();

        $byType = (clone $query)
            ->selectRaw('message_type, COUNT(*) as count')
            ->groupBy('message_type')
            ->pluck('count', 'message_type')
            ->toArray();

        return [
            'total' => $total,
            'unprocessed' => $unprocessed,
            'unacknowledged' => $unacknowledged,
            'by_type' => $byType,
        ];
    }
}
