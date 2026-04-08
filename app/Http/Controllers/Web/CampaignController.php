<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Blogger;
use App\Models\EmailTemplate;
use App\Jobs\ProcessCampaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CampaignController extends Controller
{
    public function index(Request $request)
    {
        $query = Campaign::where('user_id', Auth::id())
            ->withCount(['sentEmails', 'sentEmails as replied_count' => function($q) {
                $q->whereNotNull('replied_at');
            }]);
        
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        $campaigns = $query->latest()->paginate(20);
        
        foreach ($campaigns as $campaign) {
            $campaign->status_color = $this->getStatusColor($campaign->status);
            $campaign->progress_percentage = $campaign->target_count > 0 
                ? round(($campaign->sent_count / $campaign->target_count) * 100, 2)
                : 0;
            $campaign->progress_color = $this->getProgressColor($campaign->progress_percentage);
            $campaign->reply_rate = $campaign->sent_count > 0 
                ? round(($campaign->replied_count / $campaign->sent_count) * 100, 2)
                : 0;
            $campaign->reply_rate_color = $this->getReplyRateColor($campaign->reply_rate);
        }
        
        return view('campaigns.index', compact('campaigns'));
    }
    
    public function running()
    {
        return $this->index(request()->merge(['status' => 'running']));
    }
    
    public function scheduled()
    {
        return $this->index(request()->merge(['status' => 'scheduled']));
    }
    
    public function completed()
    {
        return $this->index(request()->merge(['status' => 'completed']));
    }
    
    public function create()
    {
        $templates = EmailTemplate::where('user_id', Auth::id())
            ->orWhere('is_default', true)
            ->where('is_active', true)
            ->get();
        
        $followup_templates = EmailTemplate::where('type', 'followup')
            ->where(function($q) {
                $q->where('user_id', Auth::id())
                  ->orWhere('is_default', true);
            })
            ->where('is_active', true)
            ->get();
        
        $niches = Blogger::distinct('niche')->whereNotNull('niche')->pluck('niche');
        $countries = config('countries', []);
        
        return view('campaigns.create', compact('templates', 'followup_templates', 'niches', 'countries'));
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:guest_posting,link_insertion,press_release,price_check',
            'target_count' => 'required|integer|min:1|max:10000',
            'primary_template_id' => 'required|exists:email_templates,id',
            'followup_template_id' => 'nullable|exists:email_templates,id',
            'description' => 'nullable|string',
            'filters.min_dr' => 'nullable|integer|min:0|max:100',
            'filters.max_dr' => 'nullable|integer|min:0|max:100|gte:filters.min_dr',
            'filters.min_traffic' => 'nullable|integer|min:0',
            'filters.max_traffic' => 'nullable|integer|min:0|gte:filters.min_traffic',
            'filters.niche' => 'nullable|string',
            'filters.country' => 'nullable|string|size:2',
            'scheduled_for' => 'nullable|date|after:now',
            'priority' => 'nullable|integer|min:1|max:10',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['status'] = $request->scheduled_for ? 'scheduled' : 'draft';
        $validated['filters'] = $request->filters ?? [];
        $validated['settings'] = $request->settings ?? [];
        
        $campaign = Campaign::create($validated);
        
        return redirect()->route('campaigns.show', $campaign)
            ->with('success', 'Campaign created successfully!');
    }
    
    public function show(Campaign $campaign)
    {
        
        $campaign->load([
            'sentEmails' => function($q) {
                $q->with('blogger')->latest()->limit(50);
            },
            'priceQuotes' => function($q) {
                $q->with('blogger')->latest();
            },
            'bloggers' => function($q) {
                $q->latest()->limit(10);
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
        
        return view('campaigns.show', compact('campaign', 'stats'));
    }
    
    public function edit(Campaign $campaign)
    {
        
        if (!in_array($campaign->status, ['draft', 'scheduled'])) {
            return redirect()->route('campaigns.show', $campaign)
                ->with('error', 'Only draft or scheduled campaigns can be edited.');
        }
        
        $templates = EmailTemplate::where('user_id', Auth::id())
            ->orWhere('is_default', true)
            ->where('is_active', true)
            ->get();
        
        $followup_templates = EmailTemplate::where('type', 'followup')
            ->where(function($q) {
                $q->where('user_id', Auth::id())
                  ->orWhere('is_default', true);
            })
            ->where('is_active', true)
            ->get();
        
        $niches = Blogger::distinct('niche')->whereNotNull('niche')->pluck('niche');
        $countries = config('countries', []);
        
        return view('campaigns.edit', compact('campaign', 'templates', 'followup_templates', 'niches', 'countries'));
    }
    
    public function update(Request $request, Campaign $campaign)
    {
        $this->authorize('update', $campaign);
        
        if (!in_array($campaign->status, ['draft', 'scheduled'])) {
            return redirect()->route('campaigns.show', $campaign)
                ->with('error', 'Only draft or scheduled campaigns can be updated.');
        }
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'target_count' => 'required|integer|min:1|max:10000',
            'primary_template_id' => 'required|exists:email_templates,id',
            'followup_template_id' => 'nullable|exists:email_templates,id',
            'description' => 'nullable|string',
            'filters' => 'nullable|array',
            'scheduled_for' => 'nullable|date|after:now',
            'priority' => 'nullable|integer|min:1|max:10',
        ]);
        
        $campaign->update($validated);
        
        return redirect()->route('campaigns.show', $campaign)
            ->with('success', 'Campaign updated successfully!');
    }
    
    public function destroy(Campaign $campaign)
    {
        
        if (!in_array($campaign->status, ['draft', 'completed', 'failed'])) {
            return redirect()->route('campaigns.show', $campaign)
                ->with('error', 'Only draft, completed, or failed campaigns can be deleted.');
        }
        
        $campaign->delete();
        
        return redirect()->route('campaigns.index')
            ->with('success', 'Campaign deleted successfully!');
    }
    
    public function launch(Campaign $campaign)
    { 
        
        if (!in_array($campaign->status, ['draft', 'scheduled'])) {
            return back()->with('error', 'Campaign can only be launched from draft or scheduled status.');
        }
        
        if ($campaign->scheduled_for && $campaign->scheduled_for > now()) {
            return back()->with('error', 'Campaign is scheduled for ' . $campaign->scheduled_for->format('Y-m-d H:i'));
        }
        
        $campaign->update([
            'status' => 'running',
            'started_at' => now(),
        ]);
        
        ProcessCampaign::dispatch($campaign);
        
        return back()->with('success', 'Campaign launched successfully!');
    }
    
    public function pause(Campaign $campaign)
    {
        
        if ($campaign->status !== 'running') {
            return back()->with('error', 'Only running campaigns can be paused.');
        }
        
        $campaign->update(['status' => 'paused']);
        
        return back()->with('success', 'Campaign paused successfully!');
    }
    
    public function resume(Campaign $campaign)
    {
        $this->authorize('update', $campaign);
        
        if ($campaign->status !== 'paused') {
            return back()->with('error', 'Only paused campaigns can be resumed.');
        }
        
        $campaign->update(['status' => 'running']);
        
        if ($campaign->canSendMore()) {
            ProcessCampaign::dispatch($campaign);
        }
        
        return back()->with('success', 'Campaign resumed successfully!');
    }
    
    private function getStatusColor($status)
    {
        return match($status) {
            'running' => 'success',
            'scheduled' => 'warning',
            'completed' => 'info',
            'paused' => 'secondary',
            'failed' => 'danger',
            default => 'secondary',
        };
    }
    
    private function getProgressColor($percentage)
    {
        if ($percentage >= 80) return 'success';
        if ($percentage >= 50) return 'warning';
        return 'danger';
    }
    
    private function getReplyRateColor($rate)
    {
        if ($rate >= 20) return 'success';
        if ($rate >= 10) return 'warning';
        return 'danger';
    }
}