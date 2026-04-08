<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Jobs\Workers\CampaignOrchestrator;
use App\Services\CampaignCheckpointService;
use Illuminate\Console\Command;

class CampaignResume extends Command
{
    protected $signature = 'campaign:resume
                            {campaign : The campaign ID or slug}
                            {--workers=3 : Number of worker threads}
                            {--force : Force resume without confirmation}';

    protected $description = 'Resume a paused campaign from its checkpoint';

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

        $this->info("Campaign: {$campaign->name}");
        $this->info("Status: {$campaign->status}");

        if (!in_array($campaign->status, ['paused', 'failed'])) {
            $this->warn('Campaign is not paused or failed.');
            return 1;
        }

        $checkpoint = $campaign->getActiveCheckpoint();

        if (!$checkpoint) {
            $this->error('No checkpoint found for this campaign.');
            $this->info('Use campaign:launch to start fresh.');
            return 1;
        }

        if (!$checkpoint->canResume()) {
            $this->error('Checkpoint cannot be resumed (state: ' . $checkpoint->state . ')');
            return 1;
        }

        $this->newLine();
        $this->info('=== Checkpoint Status ===');
        $this->table(['Property', 'Value'], [
            ['Checkpoint UUID', $checkpoint->checkpoint_uuid],
            ['State', $checkpoint->state],
            ['Progress', number_format($checkpoint->getProgressPercentage(), 1) . '%'],
            ['Processed', $checkpoint->processed_bloggers . ' / ' . $checkpoint->total_bloggers],
            ['Remaining', $checkpoint->getRemainingBloggers()],
            ['Failed', $checkpoint->failed_bloggers],
            ['Runtime', $this->formatDuration($checkpoint->total_runtime_seconds)],
            ['Paused At', $checkpoint->paused_at?->format('Y-m-d H:i:s') ?? 'N/A'],
        ]);

        if (!$this->option('force') && !$this->confirm('Resume campaign from this checkpoint?')) {
            return 0;
        }

        try {
            // Resume checkpoint
            $checkpointService->resumeCampaign($checkpoint);

            // Dispatch orchestrator with resume config
            $config = [
                'batch_size' => 50,
                'worker_count' => (int) $this->option('workers'),
                'checkpoint_interval' => 50,
                'heartbeat_interval' => 30,
                'max_retries' => 3,
                'retry_delay_multiplier' => 2,
                'initial_retry_delay' => 60,
            ];

            CampaignOrchestrator::dispatch($campaign, $config)
                ->onQueue('campaign-orchestrator');

            $this->info('Campaign resumed successfully!');
            $this->info('Monitor with: php artisan campaign:status ' . $campaign->id . ' --watch');

            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to resume campaign: ' . $e->getMessage());
            return 1;
        }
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
