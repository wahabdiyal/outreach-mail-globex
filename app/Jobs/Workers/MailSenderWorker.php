<?php

namespace App\Jobs\Workers;

use App\Models\Campaign;
use App\Models\CampaignCheckpoint;
use App\Models\CampaignWorkerStatus;
use App\Models\GmailAccount;
use App\Models\SentEmail;
use App\Models\ThreadMessage;
use App\Services\GmailApiService;
use App\Services\InterThreadMessenger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MailSenderWorker implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 1800; // 30 minutes
    public $maxExceptions = 3;

    protected Campaign $campaign;
    protected CampaignCheckpoint $checkpoint;
    protected array $config;
    protected array $connectionPool = [];

    public function __construct(Campaign $campaign, CampaignCheckpoint $checkpoint, array $config = [])
    {
        $this->campaign = $campaign->withoutRelations();
        $this->checkpoint = $checkpoint->withoutRelations();
        $this->config = $config;

        $this->onQueue('mail-sender');
    }

    public function handle(InterThreadMessenger $messenger, GmailApiService $gmailService)
    {
        $campaign = Campaign::with('user')->find($this->campaign->id);
        $checkpoint = CampaignCheckpoint::find($this->checkpoint->id);

        if (!$campaign || !$checkpoint) {
            Log::error('Campaign or checkpoint not found', [
                'campaign_id' => $this->campaign->id,
            ]);
            return;
        }

        // Create worker status
        $workerStatus = CampaignWorkerStatus::createForCampaign(
            $campaign,
            CampaignWorkerStatus::TYPE_SENDER,
            'mail-sender-worker-' . uniqid()
        );

        $messenger->setWorkerContext(
            CampaignWorkerStatus::TYPE_SENDER,
            $workerStatus->worker_uuid,
            $campaign->id
        );

        try {
            $workerStatus->markAsRunning();

            // Initialize connection pool
            $this->initializeConnectionPool($campaign, $gmailService);

            $this->processSending($campaign, $checkpoint, $messenger, $workerStatus, $gmailService);
        } catch (\Throwable $e) {
            Log::error('MailSenderWorker failed', [
                'campaign_id' => $campaign->id,
                'error' => $e->getMessage(),
            ]);

            $workerStatus->markAsFailed($e->getMessage());
            $messenger->sendError($e->getMessage());

            throw $e;
        } finally {
            $workerStatus->markAsStopped();
            $this->closeConnectionPool();
        }
    }

    protected function initializeConnectionPool(Campaign $campaign, GmailApiService $gmailService): void
    {
        $gmailAccounts = GmailAccount::where('user_id', $campaign->user_id)
            ->where('is_active', true)
            ->where('is_verified', true)
            ->get();

        foreach ($gmailAccounts as $account) {
            try {
                $service = clone $gmailService;
                $service->connect($account);

                $this->connectionPool[$account->id] = [
                    'account' => $account,
                    'service' => $service,
                    'last_used' => null,
                    'in_use' => false,
                    'sent_count' => 0,
                ];

                Log::debug('Added Gmail account to connection pool', [
                    'account_id' => $account->id,
                    'email' => $account->email,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Failed to add Gmail account to pool', [
                    'account_id' => $account->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (empty($this->connectionPool)) {
            throw new \RuntimeException('No Gmail accounts available for sending');
        }

        Log::info('Connection pool initialized', [
            'pool_size' => count($this->connectionPool),
        ]);
    }

    protected function getAvailableConnection(): ?array
    {
        // Sort by least used
        uasort($this->connectionPool, function ($a, $b) {
            return $a['sent_count'] <=> $b['sent_count'];
        });

        foreach ($this->connectionPool as $accountId => &$connection) {
            if ($connection['in_use']) {
                continue;
            }

            // Check daily limit
            $account = $connection['account'];
            $account->refresh();

            if (!$account->canSendEmail()) {
                continue;
            }

            $connection['in_use'] = true;
            $connection['last_used'] = now();

            return ['id' => $accountId, 'connection' => &$connection];
        }

        return null;
    }

    protected function releaseConnection(int $accountId, bool $success = true): void
    {
        if (isset($this->connectionPool[$accountId])) {
            $this->connectionPool[$accountId]['in_use'] = false;
            if ($success) {
                $this->connectionPool[$accountId]['sent_count']++;
            }
        }
    }

    protected function closeConnectionPool(): void
    {
        $this->connectionPool = [];
    }

    protected function processSending(
        Campaign $campaign,
        CampaignCheckpoint $checkpoint,
        InterThreadMessenger $messenger,
        CampaignWorkerStatus $workerStatus,
        GmailApiService $gmailService
    ): void {
        $lastHeartbeat = now();
        $heartbeatInterval = $this->config['heartbeat_interval'] ?? 30;
        $pollInterval = 1; // seconds
        $emailDelay = 3; // seconds between emails (rate limiting)

        Log::info('MailSenderWorker started', [
            'campaign_id' => $campaign->id,
            'worker_uuid' => $workerStatus->worker_uuid,
        ]);

        while (true) {
            // Heartbeat
            if (now()->diffInSeconds($lastHeartbeat) >= $heartbeatInterval) {
                $workerStatus->heartbeat();
                $messenger->sendHeartbeat(['sender' => 'active']);
                $lastHeartbeat = now();
            }

            // Check for shutdown
            if ($messenger->hasShutdownRequest()) {
                Log::info('MailSenderWorker received shutdown request', [
                    'campaign_id' => $campaign->id,
                ]);
                $messenger->acknowledgeShutdown();
                break;
            }

            // Check checkpoint state
            $checkpoint->refresh();
            if (!$checkpoint->isRunning()) {
                break;
            }

            // Get next email to send
            $email = SentEmail::where('campaign_id', $campaign->id)
                ->where('status', 'sending')
                ->orderBy('created_at')
                ->first();

            if (!$email) {
                // Check if there are still emails being processed
                $pendingCount = SentEmail::where('campaign_id', $campaign->id)
                    ->whereIn('status', ['queued', 'sending'])
                    ->count();

                if ($pendingCount === 0) {
                    Log::info('No more emails to send, stopping sender worker', [
                        'campaign_id' => $campaign->id,
                    ]);
                    break;
                }

                $workerStatus->markAsIdle();
                sleep($pollInterval);
                continue;
            }

            // Get connection from pool
            $connectionData = $this->getAvailableConnection();

            if (!$connectionData) {
                Log::warning('No Gmail accounts available, waiting...', [
                    'campaign_id' => $campaign->id,
                ]);
                sleep(60); // Wait for daily limits to reset or account to become available
                continue;
            }

            $accountId = $connectionData['id'];
            $connection = $connectionData['connection'];

            $workerStatus->markAsBusy($email->uuid, 'sending_email');
            $startTime = microtime(true);

            try {
                // Send the email
                $result = $this->sendEmail($email, $connection);

                $processingTime = (microtime(true) - $startTime) * 1000;

                if ($result['success']) {
                    $email->markAsSent($result['message_id'] ?? null, $result['thread_id'] ?? null);
                    $email->gmail_account_id = $accountId;
                    $email->save();

                    // Update campaign stats
                    $campaign->increment('sent_count');
                    $campaign->updateStats();

                    // Update blogger
                    $email->blogger->update([
                        'last_contacted' => now(),
                        'contact_count' => \DB::raw('contact_count + 1'),
                    ]);

                    // Update Gmail account stats
                    $connection['account']->incrementSentCount();

                    $messenger->sendJobComplete($email->uuid, 'email', [
                        'blogger_id' => $email->blogger_id,
                        'message_id' => $result['message_id'] ?? null,
                    ]);

                    $messenger->sendStatusUpdate('email_sent', [
                        'email_id' => $email->id,
                        'blogger_id' => $email->blogger_id,
                    ]);

                    $workerStatus->recordJobProcessed($processingTime);
                    $this->releaseConnection($accountId, true);

                    Log::info('Email sent successfully', [
                        'email_id' => $email->id,
                        'blogger_id' => $email->blogger_id,
                        'account_id' => $accountId,
                    ]);
                } else {
                    $this->handleSendFailure($email, $result['error'] ?? 'Unknown error', $messenger, $workerStatus);
                    $this->releaseConnection($accountId, false);
                }
            } catch (\Throwable $e) {
                $this->handleSendFailure($email, $e->getMessage(), $messenger, $workerStatus);
                $this->releaseConnection($accountId, false);
            }

            // Rate limiting delay
            sleep($emailDelay);
        }

        Log::info('MailSenderWorker stopped', [
            'campaign_id' => $campaign->id,
            'jobs_processed' => $workerStatus->jobs_processed,
            'jobs_failed' => $workerStatus->jobs_failed,
        ]);
    }

    protected function sendEmail(SentEmail $email, array $connection): array
    {
        $service = $connection['service'];

        return $service->sendEmail([
            'to' => $email->blogger->email,
            'subject' => $email->subject,
            'body' => $email->content,
            'tracking_token' => $email->tracking_token,
            'campaign_id' => $email->campaign_id,
            'blogger_id' => $email->blogger_id,
            'template_id' => $email->template_id,
        ]);
    }

    protected function handleSendFailure(
        SentEmail $email,
        string $error,
        InterThreadMessenger $messenger,
        CampaignWorkerStatus $workerStatus
    ): void {
        $attemptCount = ($email->attempt_count ?? 0) + 1;
        $maxRetries = $this->config['max_retries'] ?? 3;

        $email->update([
            'attempt_count' => $attemptCount,
            'error_message' => $error,
        ]);

        if ($attemptCount < $maxRetries) {
            // Request retry
            $delaySeconds = $this->calculateRetryDelay($attemptCount);

            $email->update([
                'status' => 'retry',
                'scheduled_for' => now()->addSeconds($delaySeconds),
            ]);

            $messenger->requestRetry($email->uuid, 'email', $attemptCount, $delaySeconds);

            Log::warning('Email send failed, scheduled for retry', [
                'email_id' => $email->id,
                'attempt' => $attemptCount,
                'retry_in_seconds' => $delaySeconds,
                'error' => $error,
            ]);
        } else {
            // Mark as permanently failed
            $email->markAsFailed($error);

            $messenger->sendJobFailed($email->uuid, 'email', $error, false);
            $messenger->sendStatusUpdate('email_failed', [
                'email_id' => $email->id,
                'blogger_id' => $email->blogger_id,
                'error' => $error,
            ]);

            Log::error('Email send failed permanently', [
                'email_id' => $email->id,
                'attempts' => $attemptCount,
                'error' => $error,
            ]);
        }

        $workerStatus->recordJobFailed($error);
    }

    protected function calculateRetryDelay(int $attemptNumber): int
    {
        $initialDelay = $this->config['initial_retry_delay'] ?? 60;
        $multiplier = $this->config['retry_delay_multiplier'] ?? 2;

        return $initialDelay * pow($multiplier, $attemptNumber - 1);
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('MailSenderWorker failed permanently', [
            'campaign_id' => $this->campaign->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
