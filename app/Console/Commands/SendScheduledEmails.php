<?php


// app/Console/Commands/SendScheduledEmails.php
namespace App\Console\Commands;

use App\Models\SentEmail;
use App\Jobs\SendSingleEmail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendScheduledEmails extends Command
{
    protected $signature = 'emails:send-scheduled';
    protected $description = 'Send scheduled emails';

    public function handle()
    {
        $scheduledEmails = SentEmail::where('status', 'queued')
            ->where(function($query) {
                $query->whereNull('scheduled_for')
                      ->orWhere('scheduled_for', '<=', now());
            })
            ->with(['campaign', 'blogger'])
            ->limit(100)
            ->get();
        
        foreach ($scheduledEmails as $email) {
            try {
                // Check if campaign is still running
                if ($email->campaign && $email->campaign->status !== 'running') {
                    $email->update(['status' => 'cancelled']);
                    continue;
                }
                
                // Check if blogger is still active
                if ($email->blogger->status !== 'active') {
                    $email->update(['status' => 'cancelled']);
                    continue;
                }
                
                // Dispatch job
                SendSingleEmail::dispatch($email)->onQueue('email-sending');
                
                $this->info("Queued email to {$email->blogger->email}");
                
            } catch (\Exception $e) {
                Log::error('Failed to queue scheduled email', [
                    'email_id' => $email->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        $this->info("Queued {$scheduledEmails->count()} emails for sending");
    }
}
 
