<?php
 
namespace App\Console\Commands;

use App\Models\GmailAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ResetDailyCounters extends Command
{
    protected $signature = 'counters:reset-daily';
    protected $description = 'Reset daily email counters';

    public function handle()
    {
        $resetCount = GmailAccount::where('daily_sent', '>', 0)->update(['daily_sent' => 0]);
        
        Log::info('Daily counters reset', ['accounts_reset' => $resetCount]);
        $this->info("Reset daily counters for {$resetCount} accounts");
        
        // Also clean old cache
        cache()->clear();
    }
}

