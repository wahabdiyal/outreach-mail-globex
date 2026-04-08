<?php
// app/Console/Commands/FetchGmailReplies.php
namespace App\Console\Commands;

use App\Jobs\ProcessIncomingReply;
use App\Models\GmailAccount;
use App\Services\GmailApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class FetchGmailReplies extends Command
{
    protected $signature = 'gmail:fetch-replies {--limit=100}';
    protected $description = 'Fetch new replies from all active Gmail accounts';

    public function handle()
    {
        $limit = (int) $this->option('limit');
        $accounts = GmailAccount::active()->available()->get();
        
        $totalMessages = 0;
        
        foreach ($accounts as $account) {
            try {
                $gmailService = new GmailApiService();
                $gmailService->connect($account);
                
                $messages = $gmailService->fetchReplies($limit);
                
                foreach ($messages as $message) {
                    // Check if already processed
                    $existing = \App\Models\ProcessedEmail::where('message_id', $message['id'])->exists();
                    
                    if (!$existing) {
                        ProcessIncomingReply::dispatch(
                            $message['id'],
                            $account->id,
                            $message
                        )->onQueue('reply-processing');
                        
                        // Mark as processed
                        \App\Models\ProcessedEmail::create([
                            'message_id' => $message['id'],
                            'gmail_account_id' => $account->id,
                            'processed_at' => now(),
                        ]);
                        
                        $totalMessages++;
                        
                        $this->info("Queued reply from {$message['from']} - {$message['subject']}");
                    }
                }
                
                Log::info("Fetched replies from {$account->email}", ['count' => count($messages)]);
                
            } catch (\Exception $e) {
                Log::error("Failed to fetch replies from {$account->email}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                $this->error("Error with {$account->email}: {$e->getMessage()}");
            }
        }
        
        $this->info("Total messages queued: {$totalMessages}");
        
        // Clean old processed emails
        $this->cleanOldProcessedEmails();
    }
    
    private function cleanOldProcessedEmails()
    {
        \App\Models\ProcessedEmail::where('processed_at', '<', now()->subDays(30))->delete();
    }
}
