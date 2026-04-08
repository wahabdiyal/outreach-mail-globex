<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Services\CampaignCheckpointService;
use Illuminate\Console\Command;

class CampaignPause extends Command
{
    protected $signature = 'campaign:pause
                            {campaign : The campaign ID or slug}
                            {--reason= : Reason for pausing}
                            {--force : Force pause without confirmation}';

    protected $description = 'Pause a running campaign with checkpoint save';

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

        if ($campaign->status !== 'running') {
            $this->warn('Campaign is not running.');
            return 1;
        }

        $checkpoint = $campaign->getActiveCheckpoint();

        if ($checkpoint) {
            $this->info("Current Progress: {$checkpoint->getProgressPercentage()}%");
            $this->info("Processed: {$checkpoint->processed_bloggers} / {$checkpoint->total_bloggers}");
        }

        $reason = $this->option('reason') ?? $this->ask('Reason for pausing (optional)', 'Manual pause');

        if (!$this->option('force') && !$this->confirm('Pause this campaign?')) {
            return 0;
        }

        try {
            if ($checkpoint) {
                $checkpointService->pauseCampaign($checkpoint, $reason);
            } else {
                $campaign->update(['status' => 'paused']);
            }

            $this->info('Campaign paused successfully!');
            $this->info('Resume with: php artisan campaign:resume ' . $campaign->id);

            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to pause campaign: ' . $e->getMessage());
            return 1;
        }
    }
}
