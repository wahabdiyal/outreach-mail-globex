<?php 

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Blogger;
use App\Jobs\ProcessCampaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;

class CampaignController extends Controller
{
    public function index(Request $request)
    {
        $query = Campaign::with(['user', 'primaryTemplate'])
            ->withCount([
                'sentEmails',
                'sentEmails as delivered_count' => function($q) {
                    $q->whereIn('status', ['delivered', 'opened', 'clicked', 'replied']);
                },
                'sentEmails as replied_count' => function($q) {
                    $q->whereNotNull('replied_at');
                },
                'priceQuotes as price_shared_count' => function($q) {
                    $q->where('intent', 'price_shared');
                }
            ])
            ->where('user_id', $request->user()->id);
        
        // Filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }
        
        // Search
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        
        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        // Paginate
        $perPage = $request->get('per_page', 20);
        $campaigns = $query->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $campaigns,
            'stats' => [
                'total' => Campaign::where('user_id', $request->user()->id)->count(),
                'running' => Campaign::where('user_id', $request->user()->id)->where('status', 'running')->count(),
                'completed' => Campaign::where('user_id', $request->user()->id)->where('status', 'completed')->count(),
            ]
        ]);
    }
    
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'required|in:guest_posting,link_insertion,press_release,price_check',
            'target_count' => 'required|integer|min:1|max:10000',
            'primary_template_id' => 'required|exists:email_templates,id',
            'followup_template_id' => 'nullable|exists:email_templates,id',
            'filters' => 'nullable|array',
            'filters.min_dr' => 'nullable|integer|min:0|max:100',
            'filters.max_dr' => 'nullable|integer|min:0|max:100|gte:filters.min_dr',
            'filters.min_traffic' => 'nullable|integer|min:0',
            'filters.max_traffic' => 'nullable|integer|min:0|gte:filters.min_traffic',
            'filters.niche' => 'nullable|string|max:100',
            'filters.country' => 'nullable|string|max:2',
            'scheduled_for' => 'nullable|date|after:now',
            'priority' => 'nullable|integer|min:1|max:10',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        // Check user's daily limit
        if (!$request->user()->canSendEmails()) {
            return response()->json([
                'success' => false,
                'message' => 'Daily email limit reached'
            ], 429);
        }
        
        // Estimate available bloggers
        $estimatedBloggers = $this->estimateAvailableBloggers($request->all());
        
        if ($estimatedBloggers < $request->target_count) {
            return response()->json([
                'success' => false,
                'message' => "Only {$estimatedBloggers} bloggers match your filters. Adjust filters or reduce target count.",
                'estimated_count' => $estimatedBloggers
            ], 400);
        }
        
        $campaign = Campaign::create([
            'user_id' => $request->user()->id,
            'name' => $request->name,
            'type' => $request->type,
            'target_count' => $request->target_count,
            'description' => $request->description,
            'primary_template_id' => $request->primary_template_id,
            'followup_template_id' => $request->followup_template_id,
            'filters' => $request->filters,
            'settings' => $request->settings ?? [],
            'scheduled_for' => $request->scheduled_for,
            'priority' => $request->priority ?? 1,
            'status' => $request->scheduled_for ? 'scheduled' : 'draft',
        ]);
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->performedOn($campaign)
            ->log('created_campaign');
        
        return response()->json([
            'success' => true,
            'message' => 'Campaign created successfully',
            'data' => $campaign,
            'estimated_bloggers' => $estimatedBloggers
        ], 201);
    }
    
    private function estimateAvailableBloggers(array $data): int
    {
        $query = Blogger::active();
        
        if (!empty($data['filters'])) {
            $filters = $data['filters'];
            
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
        }
        
        // Exclude recently contacted
        $query->where(function($q) {
            $q->whereNull('last_contacted')
              ->orWhere('last_contacted', '<', now()->subDays(30));
        });
        
        return $query->count();
    }
    
    public function launch(Request $request, Campaign $campaign)
    {
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        if ($campaign->status !== 'draft' && $campaign->status !== 'scheduled') {
            return response()->json([
                'success' => false,
                'message' => 'Campaign can only be launched from draft or scheduled status'
            ], 400);
        }
        
        // Check if scheduled time has arrived
        if ($campaign->scheduled_for && $campaign->scheduled_for > now()) {
            return response()->json([
                'success' => false,
                'message' => 'Campaign is scheduled for ' . $campaign->scheduled_for->format('Y-m-d H:i')
            ], 400);
        }
        
        // Update campaign status
        $campaign->update([
            'status' => 'running',
            'started_at' => now(),
        ]);
        
        // Dispatch processing job
        ProcessCampaign::dispatch($campaign)->onQueue('campaign-processing');
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->performedOn($campaign)
            ->log('launched_campaign');
        
        return response()->json([
            'success' => true,
            'message' => 'Campaign launched successfully',
            'data' => $campaign
        ]);
    }
    
    public function show(Request $request, Campaign $campaign)
    {
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        $campaign->load([
            'user',
            'primaryTemplate',
            'followupTemplate',
            'sentEmails' => function($query) {
                $query->latest()->limit(50);
            },
            'priceQuotes' => function($query) {
                $query->with('blogger')->latest();
            }
        ]);
        
        $stats = [
            'sent' => $campaign->sentEmails()->count(),
            'delivered' => $campaign->sentEmails()->whereIn('status', ['delivered', 'opened', 'clicked', 'replied'])->count(),
            'opened' => $campaign->sentEmails()->whereNotNull('opened_at')->count(),
            'clicked' => $campaign->sentEmails()->whereNotNull('clicked_at')->count(),
            'replied' => $campaign->sentEmails()->whereNotNull('replied_at')->count(),
            'price_shared' => $campaign->priceQuotes()->where('intent', 'price_shared')->count(),
            'accepted' => $campaign->priceQuotes()->where('intent', 'accepted')->count(),
            'rejected' => $campaign->priceQuotes()->where('intent', 'rejected')->count(),
        ];
        
        $stats['delivery_rate'] = $stats['sent'] > 0 ? round(($stats['delivered'] / $stats['sent']) * 100, 2) : 0;
        $stats['open_rate'] = $stats['sent'] > 0 ? round(($stats['opened'] / $stats['sent']) * 100, 2) : 0;
        $stats['reply_rate'] = $stats['sent'] > 0 ? round(($stats['replied'] / $stats['sent']) * 100, 2) : 0;
        $stats['conversion_rate'] = $stats['replied'] > 0 ? round(($stats['price_shared'] / $stats['replied']) * 100, 2) : 0;
        
        return response()->json([
            'success' => true,
            'data' => $campaign,
            'stats' => $stats,
            'progress' => $campaign->getProgressPercentage(),
        ]);
    }
    
    public function update(Request $request, Campaign $campaign)
    {
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        if (!in_array($campaign->status, ['draft', 'scheduled'])) {
            return response()->json([
                'success' => false,
                'message' => 'Campaign can only be updated in draft or scheduled status'
            ], 400);
        }
        
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'target_count' => 'sometimes|required|integer|min:1|max:10000',
            'primary_template_id' => 'sometimes|required|exists:email_templates,id',
            'followup_template_id' => 'nullable|exists:email_templates,id',
            'filters' => 'nullable|array',
            'scheduled_for' => 'nullable|date|after:now',
            'priority' => 'nullable|integer|min:1|max:10',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $campaign->update($request->only([
            'name', 'description', 'target_count', 'primary_template_id',
            'followup_template_id', 'filters', 'settings', 'scheduled_for', 'priority'
        ]));
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->performedOn($campaign)
            ->log('updated_campaign');
        
        return response()->json([
            'success' => true,
            'message' => 'Campaign updated successfully',
            'data' => $campaign
        ]);
    }
    
    public function destroy(Request $request, Campaign $campaign)
    {
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        if (!in_array($campaign->status, ['draft', 'scheduled', 'completed', 'failed'])) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete running or paused campaign'
            ], 400);
        }
        
        $campaign->delete();
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->log('deleted_campaign');
        
        return response()->json([
            'success' => true,
            'message' => 'Campaign deleted successfully'
        ]);
    }
    
    public function pause(Request $request, Campaign $campaign)
    {
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        if ($campaign->status !== 'running') {
            return response()->json([
                'success' => false,
                'message' => 'Campaign is not running'
            ], 400);
        }
        
        $campaign->update(['status' => 'paused']);
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->performedOn($campaign)
            ->log('paused_campaign');
        
        return response()->json([
            'success' => true,
            'message' => 'Campaign paused successfully'
        ]);
    }
    
    public function resume(Request $request, Campaign $campaign)
    {
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        if ($campaign->status !== 'paused') {
            return response()->json([
                'success' => false,
                'message' => 'Campaign is not paused'
            ], 400);
        }
        
        $campaign->update(['status' => 'running']);
        
        // Resume processing if needed
        if ($campaign->canSendMore()) {
            ProcessCampaign::dispatch($campaign)->onQueue('campaign-processing');
        }
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->performedOn($campaign)
            ->log('resumed_campaign');
        
        return response()->json([
            'success' => true,
            'message' => 'Campaign resumed successfully'
        ]);
    }
    
    public function stats(Request $request, Campaign $campaign)
    {
        if ($campaign->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        $timeFrame = $request->get('time_frame', '7days');
        
        $stats = $this->getCampaignStats($campaign, $timeFrame);
        
        return response()->json([
            'success' => true,
            'data' => $stats,
            'time_frame' => $timeFrame
        ]);
    }
    
    private function getCampaignStats(Campaign $campaign, string $timeFrame): array
    {
        $startDate = match($timeFrame) {
            'today' => now()->startOfDay(),
            'yesterday' => now()->subDay()->startOfDay(),
            '7days' => now()->subDays(7)->startOfDay(),
            '30days' => now()->subDays(30)->startOfDay(),
            'all' => $campaign->created_at,
            default => now()->subDays(7)->startOfDay(),
        };
        
        $endDate = now();
        
        $sentEmails = $campaign->sentEmails()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();
        
        $repliedEmails = $sentEmails->whereNotNull('replied_at');
        $openedEmails = $sentEmails->whereNotNull('opened_at');
        $clickedEmails = $sentEmails->whereNotNull('clicked_at');
        
        $priceQuotes = $campaign->priceQuotes()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();
        
        $priceShared = $priceQuotes->where('intent', 'price_shared');
        $accepted = $priceQuotes->where('intent', 'accepted');
        $rejected = $priceQuotes->where('intent', 'rejected');
        
        // Hourly distribution for today
        $hourlyData = [];
        if ($timeFrame === 'today') {
            for ($i = 0; $i < 24; $i++) {
                $hour = str_pad($i, 2, '0', STR_PAD_LEFT);
                $hourStart = $startDate->copy()->addHours($i);
                $hourEnd = $hourStart->copy()->addHour();
                
                $hourlyData[$hour] = $campaign->sentEmails()
                    ->whereBetween('created_at', [$hourStart, $hourEnd])
                    ->count();
            }
        }
        
        // Daily distribution for longer periods
        $dailyData = [];
        if (in_array($timeFrame, ['7days', '30days'])) {
            $days = $timeFrame === '7days' ? 7 : 30;
            
            for ($i = 0; $i < $days; $i++) {
                $date = $endDate->copy()->subDays($i)->format('Y-m-d');
                $dayStart = $endDate->copy()->subDays($i)->startOfDay();
                $dayEnd = $dayStart->copy()->endOfDay();
                
                $dailyData[$date] = [
                    'sent' => $campaign->sentEmails()->whereBetween('created_at', [$dayStart, $dayEnd])->count(),
                    'replied' => $campaign->sentEmails()->whereBetween('replied_at', [$dayStart, $dayEnd])->count(),
                    'opened' => $campaign->sentEmails()->whereBetween('opened_at', [$dayStart, $dayEnd])->count(),
                ];
            }
            
            $dailyData = array_reverse($dailyData, true);
        }
        
        return [
            'time_frame' => $timeFrame,
            'period' => [
                'start' => $startDate->toIso8601String(),
                'end' => $endDate->toIso8601String(),
            ],
            'totals' => [
                'sent' => $sentEmails->count(),
                'delivered' => $sentEmails->whereIn('status', ['delivered', 'opened', 'clicked', 'replied'])->count(),
                'opened' => $openedEmails->count(),
                'clicked' => $clickedEmails->count(),
                'replied' => $repliedEmails->count(),
                'price_shared' => $priceShared->count(),
                'accepted' => $accepted->count(),
                'rejected' => $rejected->count(),
            ],
            'rates' => [
                'delivery_rate' => $sentEmails->count() > 0 ? 
                    round(($sentEmails->whereIn('status', ['delivered', 'opened', 'clicked', 'replied'])->count() / $sentEmails->count()) * 100, 2) : 0,
                'open_rate' => $sentEmails->count() > 0 ? 
                    round(($openedEmails->count() / $sentEmails->count()) * 100, 2) : 0,
                'click_rate' => $sentEmails->count() > 0 ? 
                    round(($clickedEmails->count() / $sentEmails->count()) * 100, 2) : 0,
                'reply_rate' => $sentEmails->count() > 0 ? 
                    round(($repliedEmails->count() / $sentEmails->count()) * 100, 2) : 0,
                'conversion_rate' => $repliedEmails->count() > 0 ? 
                    round(($priceShared->count() / $repliedEmails->count()) * 100, 2) : 0,
            ],
            'average_prices' => [
                'guest_posting' => $priceShared->avg('guest_posting_price') ?? 0,
                'link_insertion' => $priceShared->avg('link_insertion_price') ?? 0,
                'press_release' => $priceShared->avg('press_release_price') ?? 0,
            ],
            'distribution' => [
                'hourly' => $hourlyData,
                'daily' => $dailyData,
            ],
            'intent_breakdown' => [
                'price_shared' => $priceShared->count(),
                'asks_for_offer' => $priceQuotes->where('intent', 'asks_for_offer')->count(),
                'negotiate' => $priceQuotes->where('intent', 'negotiate')->count(),
                'accepted' => $accepted->count(),
                'rejected' => $rejected->count(),
                'unclear' => $priceQuotes->where('intent', 'unclear')->count(),
                'irrelevant' => $priceQuotes->where('intent', 'irrelevant')->count(),
            ],
            'confidence_distribution' => [
                'high' => $priceQuotes->where('confidence', 'high')->count(),
                'medium' => $priceQuotes->where('confidence', 'medium')->count(),
                'low' => $priceQuotes->where('confidence', 'low')->count(),
            ],
        ];
    }
}
