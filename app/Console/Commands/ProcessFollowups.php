<?php

namespace App\Console\Commands;

use App\Jobs\SendFollowupEmails;
use Illuminate\Console\Command;

class ProcessFollowups extends Command
{
    protected $signature = 'emails:process-followups';
    protected $description = 'Process and send followup emails';

    public function handle()
    {
        SendFollowupEmails::dispatch();
        $this->info('Followup processing job dispatched');
    }
}

