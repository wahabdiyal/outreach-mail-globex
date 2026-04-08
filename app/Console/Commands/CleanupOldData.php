<?php

// app/Console/Commands/CleanupOldData.php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CleanupOldData extends Command
{
    protected $signature = 'data:cleanup {--days=30}';
    protected $description = 'Cleanup old data from database';

    public function handle()
    {
        $days = (int) $this->option('days');
        $cutoffDate = now()->subDays($days);
        
        $tables = [
            'failed_jobs' => 'failed_at',
            'activity_log' => 'created_at',
            'sent_emails' => 'created_at',
            'processed_emails' => 'processed_at',
        ];
        
        foreach ($tables as $table => $dateColumn) {
            $deleted = DB::table($table)->where($dateColumn, '<', $cutoffDate)->delete();
            Log::info("Cleaned up {$table}", ['deleted' => $deleted, 'days' => $days]);
            $this->info("Cleaned up {$deleted} records from {$table}");
        }
        
        // Soft delete old bloggers
        $deletedBloggers = \App\Models\Blogger::onlyTrashed()
            ->where('deleted_at', '<', now()->subDays(90))
            ->forceDelete();
            
        $this->info("Permanently deleted {$deletedBloggers} old bloggers");
    }
}

