<?php

namespace App\Jobs\Workers;

use App\Models\Campaign;
use App\Models\CampaignCheckpoint;
use App\Models\CampaignWorkerStatus;
use App\Models\SentEmail;
use App\Models\ThreadMessage;
use App\Services\InterThreadMessenger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MailQueueWorker implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 1800; // 30 minutes
    public $maxExceptions = 3;

    protected Campaign $campaign;
    protected CampaignCheckpoint $checkpoint;
    protected array $config;

    public function __construct(Campaign $campaign, CampaignCheckpoint $checkpoint, array $config = [])
    {
        $this->campaign = $campaign->withoutRelations();
        $this->checkpoint = $checkpoint->withoutRelations();
        $this->config = $config;

        $this->onQueue('mail-queue-worker');
    }

    public function handle(InterThreadMessenger $messenger)
    {
        $campaign = Campaign::find($this->campaign->id);
        $checkpoint = CampaignCheckpoint::find($this->checkpoint->id);

        if (!$campaign || !$checkpoint) {
            Log::error('Campaign or checkpoint not found', [
                'campaign_id' => $this->campaign->id,
                'checkpoint_id' => $this->checkpoint->id,
            ]);
            return;
        }

        // Create worker status
        $workerStatus = CampaignWorkerStatus::createForCampaign(
            $campaign,
            CampaignWorkerStatus::TYPE_QUEUE,
            'mail-queue-worker-' . uniqid()
        );

        $messenger->setWorkerContext(
            CampaignWorkerStatus::TYPE_QUEUE,
            $workerStatus->worker_uuid,
            $campaign->id
        );

        try {
            $workerStatus->markAsRunning();
            $this->processQueue($campaign, $checkpoint, $messenger, $workerStatus);
        } catch (\Throwable $e) {
            Log::error('MailQueueWorker failed', [
                'campaign_id' => $campaign->id,
                'error' => $e->getMessage(),
            ]);

            $workerStatus->markAsFailed($e->getMessage());
            $messenger->sendError($e->getMessage());

            throw $e;
        } finally {
            $workerStatus->markAsStopped();
        }
    }

    protected function processQueue(
        Campaign $campaign,
        CampaignCheckpoint $checkpoint,
        InterThreadMessenger $messenger,
        CampaignWorkerStatus $workerStatus
    ): void {
        $lastHeartbeat = now();
        $batchSize = $this->config['batch_size'] ?? 10;
        $heartbeatInterval = $this->config['heartbeat_interval'] ?? 30;
        $pollInterval = 2; // seconds

        Log::info('MailQueueWorker started', [
            'campaign_id' => $campaign->id,
            'worker_uuid' => $workerStatus->worker_uuid,
        ]);

        while (true) {
            // Heartbeat
            if (now()->diffInSeconds($lastHeartbeat) >= $heartbeatInterval) {
                $workerStatus->heartbeat();
                $messenger->sendHeartbeat(['queue' => 'processing']);
                $lastHeartbeat = now();
            }

            // Check for shutdown
            if ($messenger->hasShutdownRequest()) {
                Log::info('MailQueueWorker received shutdown request', [
                    'campaign_id' => $campaign->id,
                    'worker_uuid' => $workerStatus->worker_uuid,
                ]);
                $messenger->acknowledgeShutdown();
                break;
            }

            // Check checkpoint state
            $checkpoint->refresh();
            if (!$checkpoint->isRunning()) {
                Log::info('Checkpoint not running, stopping queue worker', [
                    'campaign_id' => $campaign->id,
                    'state' => $checkpoint->state,
                ]);
                break;
            }

            // Fetch queued emails
            $queuedEmails = SentEmail::where('campaign_id', $campaign->id)
                ->where('status', 'queued')
                ->where(function ($q) {
                    $q->whereNull('scheduled_for')
                        ->orWhere('scheduled_for', '<=', now());
                })
                ->orderBy('created_at')
                ->limit($batchSize)
                ->get();

            if ($queuedEmails->isEmpty()) {
                // Check if we should continue waiting
                $pendingCount = SentEmail::where('campaign_id', $campaign->id)
                    ->whereIn('status', ['queued', 'sending'])
                    ->count();

                if ($pendingCount === 0) {
                    Log::info('No more emails to process, stopping queue worker', [
                        'campaign_id' => $campaign->id,
                    ]);
                    break;
                }

                $workerStatus->markAsIdle();
                sleep($pollInterval);
                continue;
            }

            $workerStatus->markAsBusy('batch', 'email_batch');

            foreach ($queuedEmails as $email) {
                // Mark as sending to prevent duplicate processing
                $email->update(['status' => 'sending']);

                // Dispatch to sender queue
                \App\Jobs\SendSingleEmail::dispatch($email)
                    ->onQueue('email-sending');

                $messenger->sendJobReceived(
                    $email->uuid,
                    'email',
                    [
                        'blogger_id' => $email->blogger_id,
                        'email_id' => $email->id,
                    ]
                );

                Log::debug('Email dispatched to sender', [
                    'email_id' => $email->id,
                    'blogger_id' => $email->blogger_id,
                ]);
            }

            $workerStatus->recordJobProcessed($queuedEmails->count());

            // Rate limiting - small delay between batches
            usleep(500000); // 0.5 seconds
        }

        Log::info('MailQueueWorker stopped', [
            'campaign_id' => $campaign->id,
            'worker_uuid' => $workerStatus->worker_uuid,
            'jobs_processed' => $workerStatus->jobs_processed,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('MailQueueWorker failed permanently', [
            'campaign_id' => $this->campaign->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
