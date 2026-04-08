<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\FetchGmailEmails::class,
        \App\Console\Commands\ResetDailyLimits::class,
        \App\Console\Commands\SendCampaignEmails::class,
        \App\Console\Commands\CampaignLaunch::class,
        \App\Console\Commands\CampaignStatus::class,
        \App\Console\Commands\CampaignPause::class,
        \App\Console\Commands\CampaignResume::class,
        \App\Console\Commands\CampaignWorkerMonitor::class,
    ];

    protected function schedule(Schedule $schedule)
    {
        // Fetch new emails every 5 minutes
        $schedule->command('gmail:fetch-replies')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->runInBackground();

        // Reset daily limits at midnight
        $schedule->command('app:reset-daily-limits')
            ->dailyAt('00:00')
            ->runInBackground();

        // Check worker health every minute
        $schedule->command('campaign:workers --check-health')
            ->everyMinute()
            ->withoutOverlapping()
            ->runInBackground();

        // Cleanup old worker statuses and messages hourly
        $schedule->command('campaign:workers --cleanup')
            ->hourly()
            ->runInBackground();

        // Clean old data weekly
        $schedule->command('app:cleanup-old-data')
            ->weekly();

//        // Backup database daily
//        $schedule->command('db:backup')
//            ->daily();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}