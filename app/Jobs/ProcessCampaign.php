<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Blogger;
use App\Models\EmailTemplate;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

class ProcessCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 300;

    private Campaign $campaign;

    public function __construct(Campaign $campaign)
    {
        $this->campaign = $campaign->withoutRelations();
    }

    public function handle()
    {
        try {
            $campaign = Campaign::with(['primaryTemplate', 'user'])->find($this->campaign->id);
            
            if (!$campaign || $campaign->status !== 'running') {
                Log::warning('Campaign not found or not running', ['campaign_id' => $this->campaign->id]);
                return;
            }

            // Get bloggers based on filters
            $bloggers = $this->getFilteredBloggers($campaign);
            
            if ($bloggers->isEmpty()) {
                Log::warning('No bloggers found for campaign', ['campaign_id' => $campaign->id]);
                $campaign->update(['status' => 'completed']);
                return;
            }

            // Create batch jobs
            $jobs = [];
            $batchSize = config('mailing.batch_size', 50);
            
            foreach ($bloggers->chunk($batchSize) as $chunk) {
                $jobs[] = new SendCampaignBatch($campaign, $chunk);
            }

            // Dispatch batch
            $batch = Bus::batch($jobs)
                ->name("Campaign {$campaign->name}")
                ->allowFailures()
                ->dispatch();

            // Store batch ID
            $campaign->update(['settings->batch_id' => $batch->id]);

            Log::info('Campaign batch dispatched', [
                'campaign_id' => $campaign->id,
                'blogger_count' => $bloggers->count(),
                'batch_count' => count($jobs),
                'batch_id' => $batch->id
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process campaign', [
                'campaign_id' => $this->campaign->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            Campaign::where('id', $this->campaign->id)->update([
                'status' => 'failed'
            ]);
            
            throw $e;
        }
    }

    private function getFilteredBloggers(Campaign $campaign)
    {
        $query = Blogger::active()
            ->whereDoesntHave('campaigns', function($q) use ($campaign) {
                $q->where('campaign_id', $campaign->id);
            })
            ->where(function($q) {
                $q->whereNull('last_contacted')
                  ->orWhere('last_contacted', '<', now()->subDays(30));
            });

        // Apply filters
        $filters = $campaign->filters ?? [];
        
        if (!empty($filters['min_dr'])) {
            $query->where('domain_rating', '>=', $filters['min_dr']);
        }
        
        if (!empty($filters['max_dr'])) {
            $query->where('domain_rating', '<=', $filters['max_dr']);
        }
        
        if (!empty($filters['min_traffic'])) {
            $query->where('monthly_traffic', '>=', $filters['min_traffic']);
        }
        
        if (!empty($filters['max_traffic'])) {
            $query->where('monthly_traffic', '<=', $filters['max_traffic']);
        }
        
        if (!empty($filters['niche'])) {
            $query->where('niche', $filters['niche']);
        }
        
        if (!empty($filters['country'])) {
            $query->where('country', $filters['country']);
        }
        
        if (!empty($filters['language'])) {
            $query->where('language', $filters['language']);
        }

        // Exclude blacklisted
        $query->whereNotIn('email', function($q) {
            $q->select('email')->from('blacklist')->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });

        // Limit to campaign target
        return $query->limit($campaign->target_count - $campaign->sent_count)->get();
    }

    public function failed(\Throwable $exception)
    {
        Log::critical('ProcessCampaign job failed', [
            'campaign_id' => $this->campaign->id,
            'exception' => $exception->getMessage(),
        ]);
    }
}