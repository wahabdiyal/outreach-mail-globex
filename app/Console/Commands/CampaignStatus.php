<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Models\CampaignCheckpoint;
use App\Models\CampaignWorkerStatus;
use App\Services\CampaignCheckpointService;
use Illuminate\Console\Command;

class CampaignStatus extends Command
{
    protected $signature = 'campaign:status
                            {campaign : The campaign ID or slug}
                            {--watch : Continuously watch status}
                            {--interval=5 : Watch interval in seconds}';

    protected $description = 'Show campaign status and checkpoint progress';

    public function handle(CampaignCheckpointService $checkpointService)
    {
        $campaignInput = $this->argument('campaign');

        $campaign = Campaign::where('id', $campaignInput)
            ->orWhere('slug', $campaignInput)
            ->orWhere('uuid', $campaignInput)
            ->first();

        if (!$campaign) {
            $this->error("Campaign not found: {$campaignInput}");
            return 1;
        }

        if ($this->option('watch')) {
            $this->watchStatus($campaign, $checkpointService);
        } else {
            $this->showStatus($campaign, $checkpointService);
        }

        return 0;
    }

    protected function showStatus(Campaign $campaign, CampaignCheckpointService $checkpointService): void
    {
        $this->newLine();
        $this->info("=== Campaign: {$campaign->name} ===");
        $this->newLine();

        // Campaign info
        $this->table(['Property', 'Value'], [
            ['ID', $campaign->id],
            ['UUID', $campaign->uuid],
            ['Status', $this->formatStatus($campaign->status)],
            ['Type', $campaign->type],
            ['Target Count', $campaign->target_count],
            ['Sent Count', $campaign->sent_count],
            ['Open Rate', number_format($campaign->getOpenRate(), 1) . '%'],
            ['Reply Rate', number_format($campaign->getReplyRate(), 1) . '%'],
            ['Started At', $campaign->started_at?->format('Y-m-d H:i:s') ?? 'N/A'],
        ]);

        // Checkpoint info
        $stats = $checkpointService->getCampaignStats($campaign);

        if ($stats['has_checkpoint']) {
            $this->newLine();
            $this->info('=== Checkpoint Progress ===');
            $this->newLine();

            $this->displayProgressBar($stats['progress_percentage']);

            $this->table(['Metric', 'Value'], [
                ['State', $this->formatStatus($stats['state'])],
                ['Progress', number_format($stats['progress_percentage'], 1) . '%'],
                ['Processed', $stats['processed_bloggers'] . ' / ' . $stats['total_bloggers']],
                ['Failed', $stats['failed_bloggers']],
                ['Skipped', $stats['skipped_bloggers']],
                ['Remaining', $stats['remaining_bloggers']],
                ['Emails Queued', $stats['emails_queued']],
                ['Emails Sent', $stats['emails_sent']],
                ['Emails Failed', $stats['emails_failed']],
                ['Runtime', $this->formatDuration($stats['total_runtime_seconds'])],
                ['ETA', $stats['estimated_time_remaining'] ? $this->formatDuration($stats['estimated_time_remaining']) : 'N/A'],
                ['Consecutive Failures', $stats['consecutive_failures']],
                ['Can Resume', $stats['can_resume'] ? 'Yes' : 'No'],
            ]);
        }

        // Worker status
        $workers = CampaignWorkerStatus::forCampaign($campaign->id)->get();

        if ($workers->isNotEmpty()) {
            $this->newLine();
            $this->info('=== Workers ===');
            $this->newLine();

            $this->table(
                ['Type', 'Name', 'Status', 'Health', 'Processed', 'Failed', 'Last Heartbeat'],
                $workers->map(function ($w) {
                    return [
                        $w->worker_type,
                        substr($w->worker_name, 0, 20),
                        $this->formatStatus($w->status),
                        $w->is_healthy ? '<fg=green>Healthy</>' : '<fg=red>Unhealthy</>',
                        $w->jobs_processed,
                        $w->jobs_failed,
                        $w->last_heartbeat_at?->diffForHumans() ?? 'Never',
                    ];
                })->toArray()
            );

            $this->info("Total: {$workers->count()} workers, {$workers->filter->isHealthy()->count()} healthy");
        }
    }

    protected function watchStatus(Campaign $campaign, CampaignCheckpointService $checkpointService): void
    {
        $interval = (int) $this->option('interval');

        $this->info("Watching campaign status (Ctrl+C to stop)...");
        $this->newLine();

        while (true) {
            // Clear screen
            $this->output->write("\033[2J\033[H");

            $campaign->refresh();
            $this->showStatus($campaign, $checkpointService);

            $this->newLine();
            $this->comment("Last updated: " . now()->format('H:i:s') . " | Refreshing in {$interval}s...");

            // Check if campaign is done
            if (in_array($campaign->status, ['completed', 'failed'])) {
                $this->newLine();
                $this->info('Campaign finished. Stopping watch.');
                break;
            }

            sleep($interval);
        }
    }

    protected function displayProgressBar(float $percentage): void
    {
        $width = 50;
        $filled = (int) ($percentage / 100 * $width);
        $empty = $width - $filled;

        $bar = str_repeat('█', $filled) . str_repeat('░', $empty);
        $this->line("  [{$bar}] " . number_format($percentage, 1) . '%');
        $this->newLine();
    }

    protected function formatStatus(string $status): string
    {
        return match ($status) {
            'running', 'resuming' => "<fg=green>{$status}</>",
            'paused', 'idle' => "<fg=yellow>{$status}</>",
            'completed' => "<fg=blue>{$status}</>",
            'failed', 'dead' => "<fg=red>{$status}</>",
            default => $status,
        };
    }

    protected function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds}s";
        }

        if ($seconds < 3600) {
            $minutes = floor($seconds / 60);
            $secs = $seconds % 60;
            return "{$minutes}m {$secs}s";
        }

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        return "{$hours}h {$minutes}m";
    }
}
