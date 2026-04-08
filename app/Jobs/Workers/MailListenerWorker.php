<?php

namespace App\Jobs\Workers;

use App\Models\Campaign;
use App\Models\CampaignCheckpoint;
use App\Models\CampaignWorkerStatus;
use App\Models\GmailAccount;
use App\Models\SentEmail;
use App\Models\Blacklist;
use App\Models\ProcessedEmail;
use App\Models\ThreadMessage;
use App\Services\GmailApiService;
use App\Services\InterThreadMessenger;
use App\Jobs\ProcessIncomingReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MailListenerWorker implements ShouldQueue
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

        $this->onQueue('mail-listener');
    }

    public function handle(InterThreadMessenger $messenger, GmailApiService $gmailService)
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
            CampaignWorkerStatus::TYPE_LISTENER,
            'mail-listener-' . uniqid()
        );

        $messenger->setWorkerContext(
            CampaignWorkerStatus::TYPE_LISTENER,
            $workerStatus->worker_uuid,
            $campaign->id
        );

        try {
            $workerStatus->markAsRunning();
            $this->listenForResponses($campaign, $checkpoint, $messenger, $workerStatus, $gmailService);
        } catch (\Throwable $e) {
            Log::error('MailListenerWorker failed', [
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

    protected function listenForResponses(
        Campaign $campaign,
        CampaignCheckpoint $checkpoint,
        InterThreadMessenger $messenger,
        CampaignWorkerStatus $workerStatus,
        GmailApiService $gmailService
    ): void {
        $lastHeartbeat = now();
        $heartbeatInterval = $this->config['heartbeat_interval'] ?? 30;
        $pollInterval = 60; // Check for replies every minute
        $lastPoll = now()->subMinutes(5);

        Log::info('MailListenerWorker started', [
            'campaign_id' => $campaign->id,
            'worker_uuid' => $workerStatus->worker_uuid,
        ]);

        while (true) {
            // Heartbeat
            if (now()->diffInSeconds($lastHeartbeat) >= $heartbeatInterval) {
                $workerStatus->heartbeat();
                $messenger->sendHeartbeat(['listener' => 'active']);
                $lastHeartbeat = now();
            }

            // Check for shutdown
            if ($messenger->hasShutdownRequest()) {
                Log::info('MailListenerWorker received shutdown request');
                $messenger->acknowledgeShutdown();
                break;
            }

            // Check checkpoint state
            $checkpoint->refresh();
            if (!$checkpoint->isRunning()) {
                break;
            }

            // Only poll at intervals
            if (now()->diffInSeconds($lastPoll) < $pollInterval) {
                sleep(5);
                continue;
            }

            $lastPoll = now();
            $workerStatus->markAsBusy('polling', 'checking_replies');

            // Fetch replies from all Gmail accounts
            $gmailAccounts = GmailAccount::where('user_id', $campaign->user_id)
                ->where('is_active', true)
                ->where('is_verified', true)
                ->get();

            $totalReplies = 0;
            $totalBounces = 0;

            foreach ($gmailAccounts as $account) {
                try {
                    $gmailService->connect($account);

                    // Fetch new replies
                    $replies = $this->fetchReplies($account, $gmailService, $campaign);
                    $totalReplies += count($replies);

                    // Process each reply
                    foreach ($replies as $reply) {
                        $this->processReply($reply, $account, $messenger);
                    }

                    // Check for bounces
                    $bounces = $this->fetchBounces($account, $gmailService, $campaign);
                    $totalBounces += count($bounces);

                    // Process bounces
                    foreach ($bounces as $bounce) {
                        $this->processBounce($bounce, $account, $campaign, $messenger);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Failed to fetch from Gmail account', [
                        'account_id' => $account->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if ($totalReplies > 0 || $totalBounces > 0) {
                $workerStatus->recordJobProcessed($totalReplies + $totalBounces);

                Log::info('Processed replies and bounces', [
                    'campaign_id' => $campaign->id,
                    'replies' => $totalReplies,
                    'bounces' => $totalBounces,
                ]);
            }

            $workerStatus->markAsIdle();
        }

        Log::info('MailListenerWorker stopped', [
            'campaign_id' => $campaign->id,
            'jobs_processed' => $workerStatus->jobs_processed,
        ]);
    }

    protected function fetchReplies(
        GmailAccount $account,
        GmailApiService $gmailService,
        Campaign $campaign
    ): array {
        $replies = [];

        try {
            // Get thread IDs from sent emails
            $threadIds = SentEmail::where('campaign_id', $campaign->id)
                ->whereNotNull('thread_id')
                ->pluck('thread_id')
                ->unique()
                ->toArray();

            if (empty($threadIds)) {
                return [];
            }

            // Fetch messages from threads
            $newMessages = $gmailService->fetchReplies([
                'thread_ids' => $threadIds,
                'after' => now()->subHours(24),
                'limit' => 100,
            ]);

            foreach ($newMessages as $message) {
                $messageId = $message['id'] ?? null;

                if (!$messageId) {
                    continue;
                }

                // Check if already processed
                $alreadyProcessed = ProcessedEmail::where('gmail_account_id', $account->id)
                    ->where('message_id', $messageId)
                    ->exists();

                if (!$alreadyProcessed) {
                    $replies[] = $message;

                    // Mark as processed
                    ProcessedEmail::create([
                        'gmail_account_id' => $account->id,
                        'message_id' => $messageId,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Error fetching replies', [
                'account_id' => $account->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $replies;
    }

    protected function fetchBounces(
        GmailAccount $account,
        GmailApiService $gmailService,
        Campaign $campaign
    ): array {
        $bounces = [];

        try {
            // Search for bounce messages
            $bounceMessages = $gmailService->searchMessages([
                'query' => 'from:(mailer-daemon OR postmaster) OR subject:("delivery status" OR "undeliverable" OR "failed delivery" OR "mail delivery failed")',
                'after' => now()->subHours(24),
                'limit' => 50,
            ]);

            foreach ($bounceMessages as $message) {
                $messageId = $message['id'] ?? null;

                if (!$messageId) {
                    continue;
                }

                // Check if already processed
                $alreadyProcessed = ProcessedEmail::where('gmail_account_id', $account->id)
                    ->where('message_id', $messageId)
                    ->exists();

                if (!$alreadyProcessed) {
                    $bounces[] = $message;

                    ProcessedEmail::create([
                        'gmail_account_id' => $account->id,
                        'message_id' => $messageId,
                        'type' => 'bounce',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Error fetching bounces', [
                'account_id' => $account->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $bounces;
    }

    protected function processReply(
        array $reply,
        GmailAccount $account,
        InterThreadMessenger $messenger
    ): void {
        $messageId = $reply['id'] ?? null;

        if (!$messageId) {
            return;
        }

        // Dispatch job to process the reply
        ProcessIncomingReply::dispatch($messageId, $account->id, $reply)
            ->onQueue('reply-processing');

        $messenger->sendStatusUpdate('reply_received', [
            'message_id' => $messageId,
            'thread_id' => $reply['thread_id'] ?? null,
            'from' => $reply['from'] ?? null,
        ]);

        Log::debug('Reply dispatched for processing', [
            'message_id' => $messageId,
            'account_id' => $account->id,
        ]);
    }

    protected function processBounce(
        array $bounce,
        GmailAccount $account,
        Campaign $campaign,
        InterThreadMessenger $messenger
    ): void {
        // Extract the bounced email address from the bounce message
        $bouncedEmail = $this->extractBouncedEmail($bounce);

        if (!$bouncedEmail) {
            return;
        }

        // Find the sent email
        $sentEmail = SentEmail::where('campaign_id', $campaign->id)
            ->whereHas('blogger', function ($q) use ($bouncedEmail) {
                $q->where('email', $bouncedEmail);
            })
            ->first();

        if ($sentEmail) {
            $sentEmail->markAsBounced();

            $messenger->sendStatusUpdate('email_bounced', [
                'email_id' => $sentEmail->id,
                'blogger_id' => $sentEmail->blogger_id,
                'bounced_email' => $bouncedEmail,
            ]);

            $messenger->sendJobFailed(
                $sentEmail->uuid,
                'email',
                'Email bounced',
                false
            );
        }

        // Add to blacklist
        Blacklist::firstOrCreate(
            ['email' => $bouncedEmail],
            [
                'reason' => 'bounce',
                'type' => 'bounce',
                'source' => 'mail_listener',
            ]
        );

        Log::info('Processed bounce', [
            'bounced_email' => $bouncedEmail,
            'campaign_id' => $campaign->id,
        ]);
    }

    protected function extractBouncedEmail(array $bounce): ?string
    {
        $body = $bounce['body'] ?? '';
        $subject = $bounce['subject'] ?? '';
        $content = $body . ' ' . $subject;

        // Common patterns for bounced email addresses
        $patterns = [
            '/<?([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})>?/',
            '/Original-Recipient:.*?([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/i',
            '/Final-Recipient:.*?([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/i',
            '/delivery to ([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $content, $matches)) {
                return strtolower($matches[1]);
            }
        }

        return null;
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('MailListenerWorker failed permanently', [
            'campaign_id' => $this->campaign->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
