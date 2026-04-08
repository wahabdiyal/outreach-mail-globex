<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Models\CampaignWorkerStatus;
use App\Models\ThreadMessage;
use Illuminate\Console\Command;

class CampaignWorkerMonitor extends Command
{
    protected $signature = 'campaign:workers
                            {campaign? : The campaign ID or slug (optional)}
                            {--check-health : Check and mark dead workers}
                            {--cleanup : Cleanup old worker statuses}
                            {--messages : Show recent thread messages}';

    protected $description = 'Monitor campaign workers and their health';

    public function handle()
    {
        if ($this->option('check-health')) {
            $this->checkHealth();
            return 0;
        }

        if ($this->option('cleanup')) {
            $this->cleanup();
            return 0;
        }

        $campaignInput = $this->argument('campaign');

        if ($campaignInput) {
            $campaign = Campaign::where('id', $campaignInput)
                ->orWhere('slug', $campaignInput)
                ->orWhere('uuid', $campaignInput)
                ->first();

            if (!$campaign) {
                $this->error("Campaign not found: {$campaignInput}");
                return 1;
            }

            $this->showCampaignWorkers($campaign);
        } else {
            $this->showAllWorkers();
        }

        if ($this->option('messages')) {
            $this->showMessages($campaignInput ? $campaign->id : null);
        }

        return 0;
    }

    protected function showCampaignWorkers(Campaign $campaign): void
    {
        $this->info("=== Workers for Campaign: {$campaign->name} ===");
        $this->newLine();

        $workers = CampaignWorkerStatus::forCampaign($campaign->id)
            ->orderBy('worker_type')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($workers->isEmpty()) {
            $this->warn('No workers found for this campaign.');
            return;
        }

        $this->displayWorkersTable($workers);
    }

    protected function showAllWorkers(): void
    {
        $this->info('=== All Active Workers ===');
        $this->newLine();

        $workers = CampaignWorkerStatus::whereIn('status', [
            CampaignWorkerStatus::STATUS_STARTING,
            CampaignWorkerStatus::STATUS_RUNNING,
            CampaignWorkerStatus::STATUS_IDLE,
            CampaignWorkerStatus::STATUS_BUSY,
            CampaignWorkerStatus::STATUS_PAUSED,
        ])
        ->orderBy('campaign_id')
        ->orderBy('worker_type')
        ->get();

        if ($workers->isEmpty()) {
            $this->warn('No active workers found.');
            return;
        }

        $this->displayWorkersTable($workers, true);
    }

    protected function displayWorkersTable($workers, bool $showCampaign = false): void
    {
        $headers = ['Type', 'Status', 'Health', 'Jobs', 'Failed', 'Avg Time', 'Memory', 'Heartbeat'];

        if ($showCampaign) {
            array_unshift($headers, 'Campaign');
        }

        $rows = $workers->map(function ($w) use ($showCampaign) {
            $row = [
                $w->worker_type,
                $this->formatStatus($w->status),
                $w->is_healthy ? '<fg=green>●</>' : '<fg=red>●</>',
                $w->jobs_processed,
                $w->jobs_failed,
                number_format($w->average_processing_time_ms, 0) . 'ms',
                number_format($w->memory_usage_mb, 1) . 'MB',
                $w->last_heartbeat_at?->diffForHumans() ?? 'Never',
            ];

            if ($showCampaign) {
                array_unshift($row, $w->campaign_id);
            }

            return $row;
        })->toArray();

        $this->table($headers, $rows);

        // Summary
        $this->newLine();
        $healthy = $workers->filter->isHealthy()->count();
        $unhealthy = $workers->count() - $healthy;
        $totalJobs = $workers->sum('jobs_processed');
        $totalFailed = $workers->sum('jobs_failed');

        $this->info("Summary: {$workers->count()} workers ({$healthy} healthy, {$unhealthy} unhealthy)");
        $this->info("Total Jobs: {$totalJobs} processed, {$totalFailed} failed");
    }

    protected function checkHealth(): void
    {
        $this->info('Checking worker health...');

        $deadCount = CampaignWorkerStatus::checkAndMarkDeadWorkers();

        if ($deadCount > 0) {
            $this->warn("Marked {$deadCount} workers as unhealthy/dead");
        } else {
            $this->info('All workers are healthy');
        }

        // Show unhealthy workers
        $unhealthy = CampaignWorkerStatus::unhealthy()->get();

        if ($unhealthy->isNotEmpty()) {
            $this->newLine();
            $this->warn('=== Unhealthy Workers ===');

            $this->table(
                ['Campaign', 'Type', 'Status', 'Last Heartbeat', 'Missed', 'Last Error'],
                $unhealthy->map(fn($w) => [
                    $w->campaign_id,
                    $w->worker_type,
                    $w->status,
                    $w->last_heartbeat_at?->diffForHumans() ?? 'Never',
                    $w->missed_heartbeats,
                    substr($w->last_error ?? 'N/A', 0, 30),
                ])->toArray()
            );
        }
    }

    protected function cleanup(): void
    {
        $this->info('Cleaning up old worker statuses...');

        // Remove stopped/dead workers older than 1 day
        $deleted = CampaignWorkerStatus::whereIn('status', [
            CampaignWorkerStatus::STATUS_STOPPED,
            CampaignWorkerStatus::STATUS_DEAD,
            CampaignWorkerStatus::STATUS_FAILED,
        ])
        ->where('updated_at', '<', now()->subDay())
        ->delete();

        $this->info("Deleted {$deleted} old worker statuses");

        // Cleanup thread messages
        $expiredMessages = ThreadMessage::cleanupExpired();
        $oldMessages = ThreadMessage::cleanupOld(7);

        $this->info("Deleted {$expiredMessages} expired messages and {$oldMessages} old messages");
    }

    protected function showMessages(?int $campaignId): void
    {
        $this->newLine();
        $this->info('=== Recent Thread Messages ===');
        $this->newLine();

        $query = ThreadMessage::orderByDesc('created_at')->limit(20);

        if ($campaignId) {
            $query->where('campaign_id', $campaignId);
        }

        $messages = $query->get();

        if ($messages->isEmpty()) {
            $this->warn('No messages found.');
            return;
        }

        $this->table(
            ['Time', 'Type', 'From', 'To', 'Priority', 'Processed'],
            $messages->map(fn($m) => [
                $m->created_at->format('H:i:s'),
                $m->message_type,
                $m->source_worker_type,
                $m->destination_worker_type ?? 'broadcast',
                $m->priority,
                $m->is_processed ? 'Yes' : 'No',
            ])->toArray()
        );
    }

    protected function formatStatus(string $status): string
    {
        return match ($status) {
            'running', 'busy' => "<fg=green>{$status}</>",
            'idle', 'starting' => "<fg=cyan>{$status}</>",
            'paused', 'stopping' => "<fg=yellow>{$status}</>",
            'stopped' => "<fg=gray>{$status}</>",
            'failed', 'dead' => "<fg=red>{$status}</>",
            default => $status,
        };
    }
}
