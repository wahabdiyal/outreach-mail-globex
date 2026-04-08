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

class RetryHandlerWorker implements ShouldQueue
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

        $this->onQueue('retry-handler');
    }

    public function handle(InterThreadMessenger $messenger)
    {
        $campaign = Campaign::find($this->campaign->id);
        $checkpoint = CampaignCheckpoint::find($this->checkpoint->id);

        if (!$campaign || !$checkpoint) {
            Log::error('Campaign or checkpoint not found');
            return;
        }

        // Create worker status
        $workerStatus = CampaignWorkerStatus::createForCampaign(
            $campaign,
            CampaignWorkerStatus::TYPE_RETRY,
            'retry-handler-' . uniqid()
        );

        $messenger->setWorkerContext(
            CampaignWorkerStatus::TYPE_RETRY,
            $workerStatus->worker_uuid,
            $campaign->id
        );

        try {
            $workerStatus->markAsRunning();
            $this->processRetries($campaign, $checkpoint, $messenger, $workerStatus);
        } catch (\Throwable $e) {
            Log::error('RetryHandlerWorker failed', [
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

    protected function processRetries(
        Campaign $campaign,
        CampaignCheckpoint $checkpoint,
        InterThreadMessenger $messenger,
        CampaignWorkerStatus $workerStatus
    ): void {
        $lastHeartbeat = now();
        $heartbeatInterval = $this->config['heartbeat_interval'] ?? 30;
        $pollInterval = 10; // seconds
        $maxRetries = $this->config['max_retries'] ?? 3;

        Log::info('RetryHandlerWorker started', [
            'campaign_id' => $campaign->id,
            'worker_uuid' => $workerStatus->worker_uuid,
        ]);

        while (true) {
            // Heartbeat
            if (now()->diffInSeconds($lastHeartbeat) >= $heartbeatInterval) {
                $workerStatus->heartbeat();
                $messenger->sendHeartbeat(['retry_handler' => 'active']);
                $lastHeartbeat = now();
            }

            // Check for shutdown
            if ($messenger->hasShutdownRequest()) {
                Log::info('RetryHandlerWorker received shutdown request');
                $messenger->acknowledgeShutdown();
                break;
            }

            // Check checkpoint state
            $checkpoint->refresh();
            if (!$checkpoint->isRunning()) {
                break;
            }

            // Process retry requests from messages
            $this->processRetryRequests($campaign, $messenger, $workerStatus);

            // Find emails ready for retry
            $retryEmails = SentEmail::where('campaign_id', $campaign->id)
                ->where('status', 'retry')
                ->where('scheduled_for', '<=', now())
                ->where('attempt_count', '<', $maxRetries)
                ->orderBy('scheduled_for')
                ->limit(50)
                ->get();

            if ($retryEmails->isEmpty()) {
                // Check if campaign is still processing
                $pendingCount = SentEmail::where('campaign_id', $campaign->id)
                    ->whereIn('status', ['queued', 'sending', 'retry'])
                    ->count();

                if ($pendingCount === 0) {
                    Log::info('No more retries needed, stopping retry handler');
                    break;
                }

                $workerStatus->markAsIdle();
                sleep($pollInterval);
                continue;
            }

            $workerStatus->markAsBusy('retry_batch', 'processing_retries');

            foreach ($retryEmails as $email) {
                $this->requeue($email, $messenger, $checkpoint);
                $workerStatus->recordJobRetried();
            }

            $workerStatus->recordJobProcessed($retryEmails->count());
        }

        Log::info('RetryHandlerWorker stopped', [
            'campaign_id' => $campaign->id,
            'jobs_retried' => $workerStatus->jobs_retried,
        ]);
    }

    protected function processRetryRequests(
        Campaign $campaign,
        InterThreadMessenger $messenger,
        CampaignWorkerStatus $workerStatus
    ): void {
        $messages = ThreadMessage::forWorker(CampaignWorkerStatus::TYPE_RETRY)
            ->forCampaign($campaign->id)
            ->unprocessed()
            ->notExpired()
            ->ofType(ThreadMessage::TYPE_RETRY_REQUESTED)
            ->get();

        foreach ($messages as $message) {
            $jobId = $message->payload['job_id'] ?? null;
            $attemptNumber = $message->payload['attempt_number'] ?? 1;
            $delaySeconds = $message->payload['delay_seconds'] ?? 60;

            if ($jobId) {
                $email = SentEmail::where('uuid', $jobId)->first();

                if ($email && $email->status !== 'sent' && $email->status !== 'failed') {
                    $email->update([
                        'status' => 'retry',
                        'scheduled_for' => now()->addSeconds($delaySeconds),
                    ]);

                    $messenger->sendRetryScheduled($jobId, now()->addSeconds($delaySeconds)->timestamp);

                    Log::debug('Retry scheduled from request', [
                        'email_id' => $email->id,
                        'attempt' => $attemptNumber,
                        'delay_seconds' => $delaySeconds,
                    ]);
                }
            }

            $message->markAsProcessed();
        }
    }

    protected function requeue(
        SentEmail $email,
        InterThreadMessenger $messenger,
        CampaignCheckpoint $checkpoint
    ): void {
        // Reset status to queued for reprocessing
        $email->update([
            'status' => 'queued',
            'scheduled_for' => now(),
        ]);

        $checkpoint->recordEmailRetrying();

        $messenger->sendStatusUpdate('email_requeued', [
            'email_id' => $email->id,
            'blogger_id' => $email->blogger_id,
            'attempt' => $email->attempt_count,
        ]);

        Log::info('Email requeued for retry', [
            'email_id' => $email->id,
            'attempt' => $email->attempt_count,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('RetryHandlerWorker failed permanently', [
            'campaign_id' => $this->campaign->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
