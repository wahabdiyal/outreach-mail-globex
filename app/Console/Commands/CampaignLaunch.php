<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Jobs\Workers\CampaignOrchestrator;
use Illuminate\Console\Command;

class CampaignLaunch extends Command
{
    protected $signature = 'campaign:launch
                            {campaign : The campaign ID or slug}
                            {--batch-size=50 : Number of emails per batch}
                            {--workers=3 : Number of worker threads}
                            {--force : Force launch even if already running}';

    protected $description = 'Launch a campaign with multi-threaded workers';

    public function handle()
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
        $this->info("Target: {$campaign->target_count} bloggers");
        $this->info("Sent: {$campaign->sent_count}");

        if ($campaign->status === 'running' && !$this->option('force')) {
            $this->warn('Campaign is already running. Use --force to restart.');
            return 1;
        }

        if (!$campaign->canLaunch() && !$this->option('force')) {
            $this->error('Campaign cannot be launched. Check that it has a template and target count.');
            return 1;
        }

        $config = [
            'batch_size' => (int) $this->option('batch-size'),
            'worker_count' => (int) $this->option('workers'),
            'checkpoint_interval' => 50,
            'heartbeat_interval' => 30,
            'max_retries' => 3,
            'retry_delay_multiplier' => 2,
            'initial_retry_delay' => 60,
        ];

        $this->table(['Setting', 'Value'], collect($config)->map(fn($v, $k) => [$k, $v])->toArray());

        if (!$this->confirm('Launch campaign with these settings?')) {
            return 0;
        }

        // Update campaign status
        $campaign->update([
            'status' => 'running',
            'started_at' => $campaign->started_at ?? now(),
        ]);

        // Dispatch orchestrator
        CampaignOrchestrator::dispatch($campaign, $config)
            ->onQueue('campaign-orchestrator');

        $this->info('Campaign launched successfully!');
        $this->info('Monitor with: php artisan campaign:status ' . $campaign->id);

        return 0;
    }
}
