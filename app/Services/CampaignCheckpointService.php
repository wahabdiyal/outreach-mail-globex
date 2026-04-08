<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignCheckpoint;
use App\Models\CampaignWorkerStatus;
use App\Models\ThreadMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CampaignCheckpointService
{
    protected InterThreadMessenger $messenger;

    public function __construct(InterThreadMessenger $messenger)
    {
        $this->messenger = $messenger;
    }

    public function createCheckpoint(Campaign $campaign, int $totalBloggers): CampaignCheckpoint
    {
        return DB::transaction(function () use ($campaign, $totalBloggers) {
            // Deactivate any existing active checkpoints
            CampaignCheckpoint::forCampaign($campaign->id)
                ->active()
                ->update(['state' => 'cancelled']);

            // Create new checkpoint
            $checkpoint = CampaignCheckpoint::createForCampaign($campaign, $totalBloggers);

            // Broadcast checkpoint creation
            $this->messenger->broadcastCheckpointCreated($campaign->id, $checkpoint->checkpoint_uuid);

            Log::info("Created checkpoint for campaign {$campaign->id}", [
                'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
                'total_bloggers' => $totalBloggers,
            ]);

            return $checkpoint;
        });
    }

    public function getActiveCheckpoint(Campaign $campaign): ?CampaignCheckpoint
    {
        return CampaignCheckpoint::getActiveForCampaign($campaign);
    }

    public function getOrCreateCheckpoint(Campaign $campaign, int $totalBloggers): CampaignCheckpoint
    {
        $checkpoint = $this->getActiveCheckpoint($campaign);

        if ($checkpoint) {
            return $checkpoint;
        }

        return $this->createCheckpoint($campaign, $totalBloggers);
    }

    public function startCampaign(CampaignCheckpoint $checkpoint): CampaignCheckpoint
    {
        return DB::transaction(function () use ($checkpoint) {
            $checkpoint->markAsRunning();

            // Update campaign status
            $checkpoint->campaign->update([
                'status' => 'running',
                'started_at' => $checkpoint->campaign->started_at ?? now(),
            ]);

            $this->messenger->broadcastStatusUpdate(
                $checkpoint->campaign_id,
                'campaign_started',
                ['checkpoint_uuid' => $checkpoint->checkpoint_uuid]
            );

            Log::info("Campaign {$checkpoint->campaign_id} started", [
                'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
            ]);

            return $checkpoint;
        });
    }

    public function pauseCampaign(CampaignCheckpoint $checkpoint, string $reason = null): CampaignCheckpoint
    {
        return DB::transaction(function () use ($checkpoint, $reason) {
            $checkpoint->markAsPaused();

            // Update campaign status
            $checkpoint->campaign->update(['status' => 'paused']);

            // Request all workers to pause
            $this->messenger->broadcastShutdownRequest(
                $checkpoint->campaign_id,
                'pause',
                ['reason' => $reason]
            );

            Log::info("Campaign {$checkpoint->campaign_id} paused", [
                'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
                'reason' => $reason,
                'progress' => $checkpoint->getProgressPercentage() . '%',
            ]);

            return $checkpoint;
        });
    }

    public function resumeCampaign(CampaignCheckpoint $checkpoint): CampaignCheckpoint
    {
        if (!$checkpoint->canResume()) {
            throw new \RuntimeException("Cannot resume checkpoint in state: {$checkpoint->state}");
        }

        return DB::transaction(function () use ($checkpoint) {
            $checkpoint->markAsResuming();

            // Update campaign status
            $checkpoint->campaign->update(['status' => 'running']);

            // Broadcast resume
            $this->messenger->broadcastCheckpointRestored(
                $checkpoint->campaign_id,
                $checkpoint->checkpoint_uuid,
                [
                    'last_processed_blogger_id' => $checkpoint->last_processed_blogger_id,
                    'processed_bloggers' => $checkpoint->processed_bloggers,
                    'pending_bloggers' => $checkpoint->pending_bloggers,
                ]
            );

            Log::info("Campaign {$checkpoint->campaign_id} resuming", [
                'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
                'resuming_from_blogger' => $checkpoint->last_processed_blogger_id,
                'progress' => $checkpoint->getProgressPercentage() . '%',
            ]);

            return $checkpoint;
        });
    }

    public function completeCampaign(CampaignCheckpoint $checkpoint): CampaignCheckpoint
    {
        return DB::transaction(function () use ($checkpoint) {
            $checkpoint->markAsCompleted();

            // Update campaign
            $checkpoint->campaign->markAsCompleted();

            // Request graceful shutdown
            $this->messenger->broadcastShutdownRequest(
                $checkpoint->campaign_id,
                'complete'
            );

            Log::info("Campaign {$checkpoint->campaign_id} completed", [
                'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
                'processed' => $checkpoint->processed_bloggers,
                'failed' => $checkpoint->failed_bloggers,
                'runtime_seconds' => $checkpoint->total_runtime_seconds,
            ]);

            return $checkpoint;
        });
    }

    public function failCampaign(CampaignCheckpoint $checkpoint, string $error): CampaignCheckpoint
    {
        return DB::transaction(function () use ($checkpoint, $error) {
            $checkpoint->markAsFailed($error);

            // Update campaign
            $checkpoint->campaign->update(['status' => 'failed']);

            // Request immediate shutdown
            $this->messenger->broadcastShutdownRequest(
                $checkpoint->campaign_id,
                'failure',
                ['error' => $error]
            );

            Log::error("Campaign {$checkpoint->campaign_id} failed", [
                'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
                'error' => $error,
                'progress' => $checkpoint->getProgressPercentage() . '%',
            ]);

            return $checkpoint;
        });
    }

    public function recordProgress(
        CampaignCheckpoint $checkpoint,
        int $bloggerId,
        bool $success,
        string $error = null
    ): CampaignCheckpoint {
        $checkpoint->recordBloggerProcessed($bloggerId, $success);

        if (!$success && $error) {
            $checkpoint->last_error = $error;
            $checkpoint->save();
        }

        // Check for too many consecutive failures
        if ($checkpoint->consecutive_failures >= 10) {
            $this->failCampaign($checkpoint, 'Too many consecutive failures');
        }

        // Check if campaign is complete
        if ($checkpoint->processed_bloggers + $checkpoint->failed_bloggers + $checkpoint->skipped_bloggers >= $checkpoint->total_bloggers) {
            $this->completeCampaign($checkpoint);
        }

        // Auto-save checkpoint every 50 processed
        if ($checkpoint->processed_bloggers % 50 === 0) {
            $this->saveSnapshot($checkpoint);
        }

        return $checkpoint;
    }

    public function saveSnapshot(CampaignCheckpoint $checkpoint): void
    {
        $snapshotKey = "campaign_checkpoint:{$checkpoint->campaign_id}:snapshot";

        $snapshot = [
            'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
            'state' => $checkpoint->state,
            'processed_bloggers' => $checkpoint->processed_bloggers,
            'failed_bloggers' => $checkpoint->failed_bloggers,
            'last_processed_blogger_id' => $checkpoint->last_processed_blogger_id,
            'emails_queued' => $checkpoint->emails_queued,
            'emails_sent' => $checkpoint->emails_sent,
            'total_runtime_seconds' => $checkpoint->total_runtime_seconds,
            'worker_states' => $checkpoint->worker_states,
            'snapshot_at' => now()->toIso8601String(),
        ];

        Cache::put($snapshotKey, $snapshot, now()->addHours(24));

        Log::debug("Saved checkpoint snapshot for campaign {$checkpoint->campaign_id}");
    }

    public function loadSnapshot(Campaign $campaign): ?array
    {
        $snapshotKey = "campaign_checkpoint:{$campaign->id}:snapshot";
        return Cache::get($snapshotKey);
    }

    public function getUnprocessedBloggerIds(CampaignCheckpoint $checkpoint): array
    {
        $processedIds = $checkpoint->processed_blogger_ids ?? [];
        $failedIds = $checkpoint->failed_blogger_ids ?? [];
        $excludeIds = array_merge($processedIds, $failedIds);

        return $checkpoint->campaign->bloggers()
            ->whereNotIn('bloggers.id', $excludeIds)
            ->pluck('bloggers.id')
            ->toArray();
    }

    public function getCampaignStats(Campaign $campaign): array
    {
        $checkpoint = $this->getActiveCheckpoint($campaign);

        if (!$checkpoint) {
            return [
                'has_checkpoint' => false,
                'campaign_status' => $campaign->status,
            ];
        }

        $workers = CampaignWorkerStatus::forCampaign($campaign->id)->get();
        $healthyWorkers = $workers->filter->isHealthy()->count();

        return [
            'has_checkpoint' => true,
            'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
            'state' => $checkpoint->state,
            'progress_percentage' => $checkpoint->getProgressPercentage(),
            'total_bloggers' => $checkpoint->total_bloggers,
            'processed_bloggers' => $checkpoint->processed_bloggers,
            'failed_bloggers' => $checkpoint->failed_bloggers,
            'skipped_bloggers' => $checkpoint->skipped_bloggers,
            'remaining_bloggers' => $checkpoint->getRemainingBloggers(),
            'emails_queued' => $checkpoint->emails_queued,
            'emails_sent' => $checkpoint->emails_sent,
            'emails_failed' => $checkpoint->emails_failed,
            'total_runtime_seconds' => $checkpoint->total_runtime_seconds,
            'estimated_time_remaining' => $checkpoint->getEstimatedTimeRemaining(),
            'consecutive_failures' => $checkpoint->consecutive_failures,
            'workers' => [
                'total' => $workers->count(),
                'healthy' => $healthyWorkers,
                'unhealthy' => $workers->count() - $healthyWorkers,
            ],
            'can_resume' => $checkpoint->canResume(),
            'started_at' => $checkpoint->started_at?->toIso8601String(),
            'paused_at' => $checkpoint->paused_at?->toIso8601String(),
        ];
    }

    public function cleanupOldCheckpoints(int $daysOld = 30): int
    {
        return CampaignCheckpoint::where('created_at', '<', now()->subDays($daysOld))
            ->whereIn('state', ['completed', 'cancelled', 'failed'])
            ->delete();
    }
}
