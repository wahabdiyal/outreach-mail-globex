<?php
// app/Jobs/SendSingleEmail.php
namespace App\Jobs;

use App\Models\SentEmail;
use App\Models\GmailAccount;
use App\Services\GmailApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendSingleEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 120;
    public $maxExceptions = 2;
    public $backoff = [60, 300, 600];

    private SentEmail $sentEmail;

    public function __construct(SentEmail $sentEmail)
    {
        $this->sentEmail = $sentEmail->withoutRelations();
    }

    public function handle()
    {
        try {
            $sentEmail = SentEmail::find($this->sentEmail->id);
            
            if (!$sentEmail || $sentEmail->status !== 'queued') {
                Log::warning('Email not found or not queued', ['email_id' => $this->sentEmail->id]);
                return;
            }

            // Select available Gmail account
            $gmailAccount = $this->selectGmailAccount();
            
            if (!$gmailAccount) {
                Log::warning('No available Gmail accounts', ['email_id' => $sentEmail->id]);
                $this->release(300); // Retry in 5 minutes
                return;
            }

            // Update email with selected account
            $sentEmail->gmail_account_id = $gmailAccount->id;
            $sentEmail->save();

            // Send email
            $gmailService = new GmailApiService();
            $gmailService->connect($gmailAccount);
            
            $result = $gmailService->sendEmail([
                'to' => $sentEmail->blogger->email,
                'subject' => $sentEmail->subject,
                'body' => $sentEmail->content,
                'tracking_token' => $sentEmail->tracking_token,
                'campaign_id' => $sentEmail->campaign_id,
                'blogger_id' => $sentEmail->blogger_id,
                'template_id' => $sentEmail->template_id,
            ]);

            if ($result['success']) {
                $sentEmail->markAsSent($result['message_id'] ?? null, $result['thread_id'] ?? null);
                Log::info('Email sent successfully', [
                    'email_id' => $sentEmail->id,
                    'blogger_id' => $sentEmail->blogger_id,
                    'account_id' => $gmailAccount->id,
                ]);
            } else {
                $sentEmail->markAsFailed($result['error'] ?? 'Unknown error');
                Log::error('Email sending failed', [
                    'email_id' => $sentEmail->id,
                    'error' => $result['error'] ?? 'Unknown',
                ]);
            }

        } catch (\Exception $e) {
            Log::error('SendSingleEmail job failed', [
                'email_id' => $this->sentEmail->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            if ($this->sentEmail) {
                SentEmail::where('id', $this->sentEmail->id)->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'attempt_count' => \DB::raw('attempt_count + 1'),
                ]);
            }
            
            throw $e;
        }
    }

    private function selectGmailAccount(): ?GmailAccount
    {
        return GmailAccount::available()
            ->where('user_id', $this->sentEmail->campaign->user_id)
            ->orderBy('daily_sent') // Use least used account first
            ->orderBy('success_rate', 'desc')
            ->first();
    }

    public function failed(\Throwable $exception)
    {
        Log::critical('SendSingleEmail job failed permanently', [
            'email_id' => $this->sentEmail->id,
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
        
        // Mark as failed permanently
        if ($this->sentEmail) {
            SentEmail::where('id', $this->sentEmail->id)->update([
                'status' => 'failed',
                'error_message' => 'Permanent failure: ' . $exception->getMessage(),
            ]);
        }
    }
}

// app/Jobs/ProcessIncomingReply.php
namespace App\Jobs;

use App\Models\SentEmail;
use App\Models\PriceQuote;
use App\Services\BloggerEmailAnalyzer;
use App\Services\GmailApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessIncomingReply implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 90;
    public $maxExceptions = 2;

    private string $messageId;
    private int $gmailAccountId;
    private array $emailData;

    public function __construct(string $messageId, int $gmailAccountId, array $emailData = [])
    {
        $this->messageId = $messageId;
        $this->gmailAccountId = $gmailAccountId;
        $this->emailData = $emailData;
    }

    public function handle()
    {
        try {
            $gmailService = new GmailApiService();
            $analyzer = new BloggerEmailAnalyzer();
            
            $gmailAccount = \App\Models\GmailAccount::find($this->gmailAccountId);
            
            if (!$gmailAccount) {
                Log::error('Gmail account not found', ['account_id' => $this->gmailAccountId]);
                return;
            }
            
            $gmailService->connect($gmailAccount);
            
            // Get email details if not provided
            if (empty($this->emailData)) {
                $emailDetails = $gmailService->getMessageDetails($this->messageId);
            } else {
                $emailDetails = $this->emailData;
            }
            
            // Find related sent email by thread or from email
            $sentEmail = $this->findRelatedSentEmail($emailDetails);
            
            if (!$sentEmail) {
                Log::warning('No matching sent email found for reply', [
                    'from' => $emailDetails['from'] ?? '',
                    'subject' => $emailDetails['subject'] ?? '',
                ]);
                return;
            }
            
            // Analyze the email content
            $analysis = $analyzer->analyze($emailDetails['body'], $sentEmail);
            
            // Update sent email record
            $sentEmail->markAsReplied();
            
            // Create price quote if applicable
            if (in_array($analysis['intent'], ['price_shared', 'negotiate', 'accepted', 'asks_for_offer', 'rejected'])) {
                $priceQuote = PriceQuote::create([
                    'blogger_id' => $sentEmail->blogger_id,
                    'campaign_id' => $sentEmail->campaign_id,
                    'sent_email_id' => $sentEmail->id,
                    'guest_posting_price' => $analysis['services']['guest_posting'],
                    'link_insertion_price' => $analysis['services']['link_insertion'],
                    'press_release_price' => $analysis['services']['press_releases'],
                    'currency' => $this->detectCurrency($emailDetails['body']),
                    'intent' => $analysis['intent'],
                    'confidence' => $analysis['confidence'],
                    'original_message' => substr($emailDetails['body'], 0, 5000),
                    'analysis_raw' => json_encode($analysis),
                    'extracted_data' => $analysis['extracted_data'] ?? [],
                    'is_negotiated' => $analysis['is_negotiated'] ?? false,
                ]);
                
                // Convert to USD
                $priceQuote->convertToUSD();
                
                // Update blogger prices if high confidence
                if ($analysis['confidence'] === 'high' && $analysis['intent'] === 'price_shared') {
                    $blogger = $sentEmail->blogger;
                    
                    if ($analysis['services']['guest_posting'] > 0) {
                        $blogger->guest_posting_price = $analysis['services']['guest_posting'];
                    }
                    if ($analysis['services']['link_insertion'] > 0) {
                        $blogger->link_insertion_price = $analysis['services']['link_insertion'];
                    }
                    if ($analysis['services']['press_releases'] > 0) {
                        $blogger->press_release_price = $analysis['services']['press_releases'];
                    }
                    
                    $blogger->save();
                }
                
                // Check if followup is needed
                if ($priceQuote->shouldFollowUp()) {
                    $this->scheduleFollowup($sentEmail, $priceQuote);
                }
                
                // Log activity
                activity()
                    ->performedOn($sentEmail)
                    ->withProperties(['analysis' => $analysis])
                    ->log('email_reply_processed');
            }
            
            Log::info('Processed incoming reply', [
                'message_id' => $this->messageId,
                'sent_email_id' => $sentEmail->id,
                'intent' => $analysis['intent'],
                'confidence' => $analysis['confidence']
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to process incoming reply', [
                'message_id' => $this->messageId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            throw $e;
        }
    }

    private function findRelatedSentEmail(array $emailDetails): ?SentEmail
    {
        // Try by thread ID first
        if (!empty($emailDetails['thread_id'])) {
            $sentEmail = SentEmail::where('thread_id', $emailDetails['thread_id'])
                ->orWhere('message_id', $emailDetails['thread_id'])
                ->first();
                
            if ($sentEmail) return $sentEmail;
        }
        
        // Try by from email
        if (!empty($emailDetails['from'])) {
            $fromEmail = $this->extractEmail($emailDetails['from']);
            
            $sentEmail = SentEmail::whereHas('blogger', function($query) use ($fromEmail) {
                $query->where('email', $fromEmail);
            })
            ->latest()
            ->first();
            
            if ($sentEmail) return $sentEmail;
        }
        
        // Try by subject matching
        if (!empty($emailDetails['subject'])) {
            $subject = $emailDetails['subject'];
            
            $sentEmail = SentEmail::where('subject', 'like', '%' . $subject . '%')
                ->orWhere('subject', 'like', '%Re:%' . $subject . '%')
                ->orWhere('subject', 'like', '%Fw:%' . $subject . '%')
                ->latest()
                ->first();
                
            if ($sentEmail) return $sentEmail;
        }
        
        return null;
    }

    private function extractEmail(string $fromString): string
    {
        if (preg_match('/<(.+?)>/', $fromString, $matches)) {
            return $matches[1];
        }
        
        return trim($fromString);
    }

    private function detectCurrency(string $content): string
    {
        $currencies = [
            'USD' => ['usd', 'dollar', '\$'],
            'EUR' => ['eur', 'euro', '€'],
            'GBP' => ['gbp', 'pound', '£'],
            'INR' => ['inr', 'rupee', '₹'],
        ];
        
        $content = strtolower($content);
        
        foreach ($currencies as $currency => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match("/\b{$pattern}\b/", $content)) {
                    return $currency;
                }
            }
        }
        
        return 'USD';
    }

    private function scheduleFollowup(SentEmail $sentEmail, PriceQuote $priceQuote)
    {
        // Determine followup template based on intent
        $templateType = match($priceQuote->intent) {
            'asks_for_offer' => 'negotiation',
            'negotiate' => 'negotiation',
            'unclear' => 'followup',
            default => null,
        };
        
        if (!$templateType) return;
        
        // Find appropriate template
        $template = \App\Models\EmailTemplate::where('type', $templateType)
            ->where('user_id', $sentEmail->campaign->user_id)
            ->where('is_active', true)
            ->orderBy('priority')
            ->first();
            
        if (!$template) return;
        
        // Schedule followup for 2 days later
        $followupDate = now()->addDays(2);
        
        \App\Models\FollowupSchedule::create([
            'sent_email_id' => $sentEmail->id,
            'template_id' => $template->id,
            'sequence_number' => $sentEmail->followups()->count() + 1,
            'days_after_previous' => 2,
            'trigger' => 'specific_response',
            'trigger_conditions' => ['intent' => $priceQuote->intent],
            'scheduled_for' => $followupDate,
            'status' => 'scheduled',
        ]);
        
        Log::info('Scheduled followup', [
            'sent_email_id' => $sentEmail->id,
            'followup_date' => $followupDate,
            'template_id' => $template->id
        ]);
    }

    public function failed(\Throwable $exception)
    {
        Log::critical('ProcessIncomingReply job failed permanently', [
            'message_id' => $this->messageId,
            'exception' => $exception->getMessage(),
        ]);
    }
}
 
