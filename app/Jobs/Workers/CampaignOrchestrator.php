<?php

namespace App\Jobs\Workers;

use App\Models\Campaign;
use App\Models\Blogger;
use App\Models\CampaignCheckpoint;
use App\Models\CampaignWorkerStatus;
use App\Models\ThreadMessage;
use App\Services\CampaignCheckpointService;
use App\Services\InterThreadMessenger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CampaignOrchestrator implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 3600; // 1 hour max
    public $maxExceptions = 3;

    protected Campaign $campaign;
    protected array $config;

    public function __construct(Campaign $campaign, array $config = [])
    {
        $this->campaign = $campaign->withoutRelations();
        $this->config = array_merge([
            'batch_size' => 50,
            'worker_count' => 3,
            'checkpoint_interval' => 50,
            'heartbeat_interval' => 30,
            'max_retries' => 3,
            'retry_delay_multiplier' => 2,
            'initial_retry_delay' => 60,
        ], $config);

        $this->onQueue('campaign-orchestrator');
    }

    public function handle(
        CampaignCheckpointService $checkpointService,
        InterThreadMessenger $messenger
    ) {
        $campaign = Campaign::with(['primaryTemplate', 'user'])->find($this->campaign->id);

        if (!$campaign) {
            Log::error('Campaign not found', ['campaign_id' => $this->campaign->id]);
            return;
        }

        // Initialize worker status
        $workerStatus = CampaignWorkerStatus::createForCampaign(
            $campaign,
            CampaignWorkerStatus::TYPE_ORCHESTRATOR,
            'campaign-orchestrator-' . $campaign->id
        );

        $messenger->setWorkerContext(
            CampaignWorkerStatus::TYPE_ORCHESTRATOR,
            $workerStatus->worker_uuid,
            $campaign->id
        );

        try {
            $workerStatus->markAsRunning();

            // Get bloggers to process
            $bloggers = $this->getFilteredBloggers($campaign);
            $totalBloggers = $bloggers->count();

            if ($totalBloggers === 0) {
                Log::warning('No bloggers found for campaign', ['campaign_id' => $campaign->id]);
                $campaign->update(['status' => 'completed']);
                $workerStatus->markAsStopped();
                return;
            }

            // Create or resume checkpoint
            $checkpoint = $checkpointService->getOrCreateCheckpoint($campaign, $totalBloggers);

            // If resuming, filter out already processed bloggers
            if ($checkpoint->processed_bloggers > 0) {
                $bloggers = $bloggers->whereNotIn('id', $checkpoint->processed_blogger_ids ?? []);
                Log::info('Resuming campaign from checkpoint', [
                    'campaign_id' => $campaign->id,
                    'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
                    'already_processed' => $checkpoint->processed_bloggers,
                    'remaining' => $bloggers->count(),
                ]);
            }

            // Start campaign
            $checkpointService->startCampaign($checkpoint);

            // Dispatch worker jobs
            $this->dispatchWorkers($campaign, $checkpoint, $bloggers, $messenger);

            // Monitor loop
            $this->monitorCampaign($campaign, $checkpoint, $checkpointService, $messenger, $workerStatus);

        } catch (\Throwable $e) {
            Log::error('CampaignOrchestrator failed', [
                'campaign_id' => $campaign->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $workerStatus->markAsFailed($e->getMessage());
            $messenger->sendError($e->getMessage(), ['campaign_id' => $campaign->id]);

            if (isset($checkpoint)) {
                $checkpointService->failCampaign($checkpoint, $e->getMessage());
            }

            throw $e;
        } finally {
            $workerStatus->markAsStopped();
        }
    }

    protected function dispatchWorkers(
        Campaign $campaign,
        CampaignCheckpoint $checkpoint,
        $bloggers,
        InterThreadMessenger $messenger
    ): void {
        $batches = $bloggers->chunk($this->config['batch_size']);
        $totalBatches = $batches->count();

        $checkpoint->update(['total_batches' => $totalBatches]);

        Log::info('Dispatching campaign workers', [
            'campaign_id' => $campaign->id,
            'total_bloggers' => $bloggers->count(),
            'total_batches' => $totalBatches,
            'worker_count' => $this->config['worker_count'],
        ]);

        // Dispatch mail queue workers
        for ($i = 0; $i < $this->config['worker_count']; $i++) {
            MailQueueWorker::dispatch($campaign, $checkpoint, $this->config)
                ->onQueue('mail-queue-worker');
        }

        // Dispatch mail sender workers
        for ($i = 0; $i < $this->config['worker_count']; $i++) {
            MailSenderWorker::dispatch($campaign, $checkpoint, $this->config)
                ->onQueue('mail-sender');
        }

        // Dispatch retry handler
        RetryHandlerWorker::dispatch($campaign, $checkpoint, $this->config)
            ->onQueue('retry-handler');

        // Dispatch mail listener
        MailListenerWorker::dispatch($campaign, $checkpoint, $this->config)
            ->onQueue('mail-listener');

        // Queue blogger batches
        $batchNumber = 0;
        foreach ($batches as $batch) {
            $batchNumber++;
            foreach ($batch as $blogger) {
                $this->queueBloggerForProcessing($campaign, $checkpoint, $blogger, $batchNumber);
            }
            $checkpoint->updateBatchProgress($batchNumber, 'queued', ['count' => $batch->count()]);
        }

        $messenger->broadcastStatusUpdate(
            $campaign->id,
            'workers_dispatched',
            [
                'total_batches' => $totalBatches,
                'worker_count' => $this->config['worker_count'],
            ]
        );
    }

    protected function queueBloggerForProcessing(
        Campaign $campaign,
        CampaignCheckpoint $checkpoint,
        Blogger $blogger,
        int $batchNumber
    ): void {
        // Create the pending email record
        $sentEmail = \App\Models\SentEmail::create([
            'uuid' => \Str::uuid(),
            'campaign_id' => $campaign->id,
            'blogger_id' => $blogger->id,
            'user_id' => $campaign->user_id,
            'template_id' => $campaign->primary_template_id,
            'subject' => $campaign->primaryTemplate->render($blogger, 'subject'),
            'content' => $campaign->primaryTemplate->render($blogger),
            'status' => 'queued',
            'type' => 'initial',
            'tracking_token' => \Str::random(32),
            'scheduled_for' => now(),
            'metadata' => [
                'batch_number' => $batchNumber,
                'checkpoint_uuid' => $checkpoint->checkpoint_uuid,
            ],
        ]);

        $checkpoint->recordEmailQueued();

        // Associate blogger with campaign
        $campaign->bloggers()->syncWithoutDetaching([
            $blogger->id => ['status' => 'queued', 'created_at' => now(), 'updated_at' => now()]
        ]);
    }

    protected function monitorCampaign(
        Campaign $campaign,
        CampaignCheckpoint $checkpoint,
        CampaignCheckpointService $checkpointService,
        InterThreadMessenger $messenger,
        CampaignWorkerStatus $workerStatus
    ): void {
        $lastHeartbeat = now();
        $checkInterval = 5; // seconds

        while (true) {
            // Heartbeat
            if (now()->diffInSeconds($lastHeartbeat) >= $this->config['heartbeat_interval']) {
                $workerStatus->heartbeat();
                $messenger->sendHeartbeat([
                    'progress' => $checkpoint->getProgressPercentage(),
                    'processed' => $checkpoint->processed_bloggers,
                    'failed' => $checkpoint->failed_bloggers,
                ]);
                $lastHeartbeat = now();
            }

            // Refresh checkpoint
            $checkpoint->refresh();

            // Check for shutdown request
            if ($messenger->hasShutdownRequest()) {
                $shutdownMessage = $messenger->getShutdownRequest();
                Log::info('Received shutdown request', [
                    'campaign_id' => $campaign->id,
                    'reason' => $shutdownMessage->payload['reason'] ?? 'unknown',
                ]);

                $shutdownMessage->markAsProcessed();
                $messenger->acknowledgeShutdown();

                if ($shutdownMessage->payload['reason'] === 'pause') {
                    $checkpointService->pauseCampaign($checkpoint);
                } elseif ($shutdownMessage->payload['reason'] === 'complete') {
                    $checkpointService->completeCampaign($checkpoint);
                }

                break;
            }

            // Check if campaign is complete
            $totalProcessed = $checkpoint->processed_bloggers + $checkpoint->failed_bloggers + $checkpoint->skipped_bloggers;
            if ($totalProcessed >= $checkpoint->total_bloggers) {
                Log::info('Campaign processing complete', [
                    'campaign_id' => $campaign->id,
                    'processed' => $checkpoint->processed_bloggers,
                    'failed' => $checkpoint->failed_bloggers,
                    'skipped' => $checkpoint->skipped_bloggers,
                ]);

                $checkpointService->completeCampaign($checkpoint);
                break;
            }

            // Check worker health
            $this->checkWorkerHealth($campaign, $messenger);

            // Process inter-thread messages
            $messenger->processMessages(function (ThreadMessage $message) use ($checkpoint, $checkpointService) {
                $this->handleMessage($message, $checkpoint, $checkpointService);
            });

            // Check for too many failures
            if ($checkpoint->consecutive_failures >= 10) {
                Log::error('Too many consecutive failures, pausing campaign', [
                    'campaign_id' => $campaign->id,
                    'consecutive_failures' => $checkpoint->consecutive_failures,
                ]);

                $checkpointService->pauseCampaign($checkpoint, 'Too many consecutive failures');
                break;
            }

            // Check campaign status in database
            $campaign->refresh();
            if (!in_array($campaign->status, ['running', 'scheduled'])) {
                Log::info('Campaign status changed, stopping orchestrator', [
                    'campaign_id' => $campaign->id,
                    'status' => $campaign->status,
                ]);
                break;
            }

            sleep($checkInterval);
        }
    }

    protected function handleMessage(
        ThreadMessage $message,
        CampaignCheckpoint $checkpoint,
        CampaignCheckpointService $checkpointService
    ): void {
        switch ($message->message_type) {
            case ThreadMessage::TYPE_JOB_COMPLETE:
                $bloggerId = $message->payload['blogger_id'] ?? null;
                if ($bloggerId) {
                    $checkpointService->recordProgress($checkpoint, $bloggerId, true);
                }
                break;

            case ThreadMessage::TYPE_JOB_FAILED:
                $bloggerId = $message->payload['blogger_id'] ?? null;
                if ($bloggerId) {
                    $checkpointService->recordProgress(
                        $checkpoint,
                        $bloggerId,
                        false,
                        $message->payload['error'] ?? null
                    );
                }
                break;

            case ThreadMessage::TYPE_STATUS_UPDATE:
                if ($message->payload['status'] === 'email_sent') {
                    $checkpoint->recordEmailSent();
                } elseif ($message->payload['status'] === 'email_failed') {
                    $checkpoint->recordEmailFailed();
                }
                break;

            case ThreadMessage::TYPE_ERROR:
                Log::warning('Worker error received', [
                    'campaign_id' => $checkpoint->campaign_id,
                    'error' => $message->payload['error'] ?? 'Unknown error',
                    'source' => $message->source_worker_type,
                ]);
                break;
        }
    }

    protected function checkWorkerHealth(Campaign $campaign, InterThreadMessenger $messenger): void
    {
        $deadWorkers = CampaignWorkerStatus::forCampaign($campaign->id)
            ->stale(90)
            ->active()
            ->get();

        foreach ($deadWorkers as $worker) {
            $worker->recordMissedHeartbeat();

            if ($worker->status === CampaignWorkerStatus::STATUS_DEAD) {
                Log::warning('Worker marked as dead', [
                    'campaign_id' => $campaign->id,
                    'worker_type' => $worker->worker_type,
                    'worker_uuid' => $worker->worker_uuid,
                ]);

                // Respawn worker if needed
                $this->respawnWorker($campaign, $worker);
            }
        }
    }

    protected function respawnWorker(Campaign $campaign, CampaignWorkerStatus $deadWorker): void
    {
        $checkpoint = CampaignCheckpoint::getActiveForCampaign($campaign);

        if (!$checkpoint || !$checkpoint->isRunning()) {
            return;
        }

        Log::info('Respawning dead worker', [
            'campaign_id' => $campaign->id,
            'worker_type' => $deadWorker->worker_type,
        ]);

        switch ($deadWorker->worker_type) {
            case CampaignWorkerStatus::TYPE_QUEUE:
                MailQueueWorker::dispatch($campaign, $checkpoint, $this->config)
                    ->onQueue('mail-queue-worker');
                break;

            case CampaignWorkerStatus::TYPE_SENDER:
                MailSenderWorker::dispatch($campaign, $checkpoint, $this->config)
                    ->onQueue('mail-sender');
                break;

            case CampaignWorkerStatus::TYPE_RETRY:
                RetryHandlerWorker::dispatch($campaign, $checkpoint, $this->config)
                    ->onQueue('retry-handler');
                break;

            case CampaignWorkerStatus::TYPE_LISTENER:
                MailListenerWorker::dispatch($campaign, $checkpoint, $this->config)
                    ->onQueue('mail-listener');
                break;
        }
    }

    protected function getFilteredBloggers(Campaign $campaign)
    {
        $query = Blogger::active()
            ->whereDoesntHave('campaigns', function ($q) use ($campaign) {
                $q->where('campaign_id', $campaign->id);
            })
            ->where(function ($q) {
                $q->whereNull('last_contacted')
                    ->orWhere('last_contacted', '<', now()->subDays(30));
            });

        $filters = $campaign->filters ?? [];

        if (!empty($filters['min_dr'])) {
            $query->where('domain_rating', '>=', $filters['min_dr']);
        }

        if (!empty($filters['max_dr'])) {
            $query->where('domain_rating', '<=', $filters['max_dr']);
        }

        if (!empty($filters['min_traffic'])) {
            $query->where('monthly_traffic', '>=', $filters['min_traffic']);
        }

        if (!empty($filters['max_traffic'])) {
            $query->where('monthly_traffic', '<=', $filters['max_traffic']);
        }

        if (!empty($filters['niche'])) {
            $query->where('niche', $filters['niche']);
        }

        if (!empty($filters['country'])) {
            $query->where('country', $filters['country']);
        }

        if (!empty($filters['language'])) {
            $query->where('language', $filters['language']);
        }

        // Exclude blacklisted
        $query->whereNotIn('email', function ($q) {
            $q->select('email')
                ->from('blacklist')
                ->where(function ($q2) {
                    $q2->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                });
        });

        return $query->limit($campaign->target_count - $campaign->sent_count)->get();
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('CampaignOrchestrator failed permanently', [
            'campaign_id' => $this->campaign->id,
            'exception' => $exception->getMessage(),
        ]);

        Campaign::where('id', $this->campaign->id)->update(['status' => 'failed']);
    }
}
