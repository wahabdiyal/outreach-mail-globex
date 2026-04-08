<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Blogger;
use App\Models\SentEmail;
use App\Models\GmailAccount;
use Illuminate\Bus\Batchable; // Import the Batchable trait
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendCampaignBatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable; // Add Batchable trait

    public $tries = 2;
    public $timeout = 600;
    public $maxExceptions = 1;

    private Campaign $campaign;
    private $bloggers;
    private $gmailAccounts;
    private $currentGmailIndex = 0;

    public function __construct(Campaign $campaign, $bloggers)
    {
        $this->campaign = $campaign->withoutRelations();
        $this->bloggers = $bloggers;
        $this->gmailAccounts = GmailAccount::available()->get();
    }

    public function handle()
    {
        $campaign = Campaign::with(['primaryTemplate', 'user'])->find($this->campaign->id);

        if (!$campaign || $campaign->status !== 'running') {
            Log::warning('Campaign batch skipped - campaign not running', ['campaign_id' => $campaign->id]);
            return;
        }

        $sentEmails = [];

        foreach ($this->bloggers as $blogger) {
            try {
                // Check if campaign can send more
                if (!$campaign->canSendMore()) {
                    break;
                }

                // Check if blogger should be contacted
                if (!$blogger->shouldContactAgain()) {
                    continue;
                }

                if ($this->gmailAccounts->isEmpty()) {
                    Log::warning('No available Gmail accounts found', ['blogger_id' => $blogger->id]);
                    continue;
                }

                $gmailAccount = $this->gmailAccounts[$this->currentGmailIndex];



                // Render email
                $template = $campaign->primaryTemplate;
                $rendered = $template->render([
                    'blogger_name' => $blogger->name,
                    'website' => $blogger->website,
                    'niche' => $blogger->niche,
                    'company_name' => config('app.name'),
                    'unsubscribe_link' => route('unsubscribe', ['email' => encrypt($blogger->email)]),
                ]);

                // Create sent email record
                $sentEmail = SentEmail::create([
                    'user_id' => $campaign->user_id,
                    'campaign_id' => $campaign->id,
                    'blogger_id' => $blogger->id,
                    'template_id' => $template->id,
                    'subject' => $rendered['subject'],
                    'content' => $rendered['body'],
                    'type' => 'initial',
                    'status' => 'queued',
                    'tracking_token' => $rendered['tracking_token'],
                    'gmail_account_id' => $gmailAccount->id
                ]);

                $sentEmails[] = $sentEmail;

                // Dispatch individual email job with delay for rate limiting
                $delay = now()->addSeconds(rand(1, 10) * count($sentEmails));
                SendSingleEmail::dispatch($sentEmail)->delay($delay);


                // Associate blogger with campaign
                $campaign->bloggers()->attach($blogger->id, [
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);

                // Update blogger
                $blogger->last_contacted = now();
                $blogger->contact_count++;
                $blogger->save();


                $this->currentGmailIndex++;
                if ($this->currentGmailIndex >= $this->gmailAccounts->count()) {
                    $this->currentGmailIndex = 0;
                }

            } catch (\Exception $e) {
                Log::error('Failed to prepare email for blogger', [
                    'campaign_id' => $campaign->id,
                    'blogger_id' => $blogger->id,
                    'error' => $e->getMessage()
                ]);
                continue;
            }
        }

        // Update campaign stats
        $campaign->updateStats();

        Log::info('Campaign batch processed', [
            'campaign_id' => $campaign->id,
            'bloggers_count' => count($this->bloggers),
            'emails_queued' => count($sentEmails)
        ]);

        // Check if campaign is complete
        if (!$campaign->canSendMore()) {
            $campaign->markAsCompleted();
        }
    }

    public function failed(\Throwable $exception)
    {
        Log::critical('SendCampaignBatch job failed', [
            'campaign_id' => $this->campaign->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}
