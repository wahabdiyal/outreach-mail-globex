<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Blogger;
use App\Models\SentEmail;
use App\Models\PriceQuote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();
        
        // Overall stats
        $stats = [
            'campaigns' => [
                'total' => Campaign::where('user_id', $user->id)->count(),
                'running' => Campaign::where('user_id', $user->id)->where('status', 'running')->count(),
                'completed' => Campaign::where('user_id', $user->id)->where('status', 'completed')->count(),
                'average_reply_rate' => Campaign::where('user_id', $user->id)
                    ->where('sent_count', '>', 0)
                    ->avg(DB::raw('replied_count / sent_count * 100')) ?? 0,
            ],
            'bloggers' => [
                'total' => Blogger::count(),
                'active' => Blogger::where('status', 'active')->count(),
                'has_price' => Blogger::where('guest_posting_price', '>', 0)
                    ->orWhere('link_insertion_price', '>', 0)
                    ->orWhere('press_release_price', '>', 0)
                    ->count(),
                'average_reply_rate' => Blogger::where('contact_count', '>', 0)
                    ->avg('reply_rate') ?? 0,
            ],
            'emails' => [
                'total_sent' => SentEmail::count(),
                'sent_today' => SentEmail::whereDate('created_at', today())->count(),
                'replied_today' => SentEmail::whereDate('replied_at', today())->count(),
                'average_reply_time' => SentEmail::whereNotNull('replied_at')
                    ->whereNotNull('sent_at')
                    ->avg(DB::raw('TIMESTAMPDIFF(HOUR, sent_at, replied_at)')) ?? 0,
            ],
            'quotes' => [
                'total' => PriceQuote::count(),
                'today' => PriceQuote::whereDate('created_at', today())->count(),
                'average_price' => PriceQuote::where('intent', 'price_shared')
                    ->where('confidence', 'high')
                    ->avg('guest_posting_price') ?? 0,
                'conversion_rate' => SentEmail::whereNotNull('replied_at')->count() > 0
                    ? round((PriceQuote::where('intent', 'price_shared')->count() / SentEmail::whereNotNull('replied_at')->count()) * 100, 2)
                    : 0,
            ],
        ];
        
        // Daily performance for last 30 days
        $dailyData = $this->getDailyPerformance(30);
        
        return view('reports.dashboard', compact('stats', 'dailyData'));
    }
    
    public function campaigns()
    {
        $user = auth()->user();
        
        $campaigns = Campaign::where('user_id', $user->id)
            ->withCount(['sentEmails', 'priceQuotes'])
            ->with(['primaryTemplate'])
            ->latest()
            ->get();
        
        foreach ($campaigns as $campaign) {
            $campaign->progress_percentage = $campaign->target_count > 0 
                ? round(($campaign->sent_count / $campaign->target_count) * 100, 2)
                : 0;
            $campaign->reply_rate = $campaign->sent_count > 0 
                ? round(($campaign->replied_count / $campaign->sent_count) * 100, 2)
                : 0;
            $campaign->conversion_rate = $campaign->replied_count > 0 
                ? round(($campaign->price_shared_count / $campaign->replied_count) * 100, 2)
                : 0;
        }
        
        // Campaign performance summary
        $summary = [
            'total_campaigns' => $campaigns->count(),
            'total_emails_sent' => $campaigns->sum('sent_count'),
            'total_replies' => $campaigns->sum('replied_count'),
            'total_price_quotes' => $campaigns->sum('price_shared_count'),
            'average_reply_rate' => $campaigns->avg('reply_rate') ?? 0,
            'average_conversion_rate' => $campaigns->avg('conversion_rate') ?? 0,
            'best_performing' => $campaigns->sortByDesc('reply_rate')->first(),
            'worst_performing' => $campaigns->where('reply_rate', '>', 0)->sortBy('reply_rate')->first(),
        ];
        
        return view('reports.campaigns', compact('campaigns', 'summary'));
    }
    
    public function bloggers()
    {
        $bloggers = Blogger::withCount(['sentEmails', 'priceQuotes'])
            ->with(['sentEmails' => function($q) {
                $q->latest()->limit(1);
            }])
            ->paginate(50);
        
        foreach ($bloggers as $blogger) {
            $blogger->status_color = $this->getStatusColor($blogger->status);
            $blogger->email_quality_color = $this->getEmailQualityColor($blogger->email_quality_score);
            $blogger->reply_rate_color = $this->getReplyRateColor($blogger->reply_rate);
        }
        
        // Blogger insights
        $insights = [
            'total' => Blogger::count(),
            'by_status' => Blogger::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status'),
            'by_niche' => Blogger::select('niche', DB::raw('count(*) as count'))
                ->whereNotNull('niche')
                ->groupBy('niche')
                ->orderByDesc('count')
                ->limit(10)
                ->get(),
            'dr_distribution' => $this->getDRDistribution(),
            'price_distribution' => $this->getPriceDistribution(),
            'engagement_stats' => [
                'never_contacted' => Blogger::whereNull('last_contacted')->count(),
                'contacted_once' => Blogger::where('contact_count', 1)->count(),
                'contacted_multiple' => Blogger::where('contact_count', '>', 1)->count(),
                'has_replied' => Blogger::where('reply_count', '>', 0)->count(),
                'average_reply_rate' => Blogger::where('contact_count', '>', 0)->avg('reply_rate') ?? 0,
            ],
        ];
        
        return view('reports.bloggers', compact('bloggers', 'insights'));
    }
    
    public function email()
    {
        $user = auth()->user();
        
        // Email performance by day
        $dailyPerformance = SentEmail::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('COUNT(*) as sent'),
            DB::raw('SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened'),
            DB::raw('SUM(CASE WHEN clicked_at IS NOT NULL THEN 1 ELSE 0 END) as clicked'),
            DB::raw('SUM(CASE WHEN replied_at IS NOT NULL THEN 1 ELSE 0 END) as replied')
        )
        ->where('created_at', '>=', now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date')
        ->get();
        
        // Email performance by hour
        $hourlyPerformance = SentEmail::select(
            DB::raw('HOUR(created_at) as hour'),
            DB::raw('COUNT(*) as sent'),
            DB::raw('SUM(CASE WHEN replied_at IS NOT NULL THEN 1 ELSE 0 END) as replied')
        )
        ->groupBy('hour')
        ->orderBy('hour')
        ->get();
        
        // Template performance
        $templatePerformance = DB::table('sent_emails')
            ->join('email_templates', 'sent_emails.template_id', '=', 'email_templates.id')
            ->select(
                'email_templates.name',
                DB::raw('COUNT(sent_emails.id) as sent'),
                DB::raw('SUM(CASE WHEN sent_emails.replied_at IS NOT NULL THEN 1 ELSE 0 END) as replied'),
                DB::raw('ROUND(AVG(TIMESTAMPDIFF(HOUR, sent_emails.sent_at, sent_emails.replied_at)), 2) as avg_reply_time')
            )
            ->where('sent_emails.created_at', '>=', now()->subDays(90))
            ->groupBy('email_templates.id', 'email_templates.name')
            ->orderByDesc('sent')
            ->limit(10)
            ->get();
        
        // Overall stats
        $stats = [
            'total_sent' => SentEmail::count(),
            'total_delivered' => SentEmail::whereIn('status', ['delivered', 'opened', 'clicked', 'replied'])->count(),
            'total_opened' => SentEmail::whereNotNull('opened_at')->count(),
            'total_clicked' => SentEmail::whereNotNull('clicked_at')->count(),
            'total_replied' => SentEmail::whereNotNull('replied_at')->count(),
            'delivery_rate' => SentEmail::count() > 0 
                ? round((SentEmail::whereIn('status', ['delivered', 'opened', 'clicked', 'replied'])->count() / SentEmail::count()) * 100, 2)
                : 0,
            'open_rate' => SentEmail::count() > 0 
                ? round((SentEmail::whereNotNull('opened_at')->count() / SentEmail::count()) * 100, 2)
                : 0,
            'click_rate' => SentEmail::count() > 0 
                ? round((SentEmail::whereNotNull('clicked_at')->count() / SentEmail::count()) * 100, 2)
                : 0,
            'reply_rate' => SentEmail::count() > 0 
                ? round((SentEmail::whereNotNull('replied_at')->count() / SentEmail::count()) * 100, 2)
                : 0,
            'average_reply_time' => SentEmail::whereNotNull('replied_at')
                ->whereNotNull('sent_at')
                ->avg(DB::raw('TIMESTAMPDIFF(HOUR, sent_at, replied_at)')) ?? 0,
        ];
        
        return view('reports.email', compact('dailyPerformance', 'hourlyPerformance', 'templatePerformance', 'stats'));
    }
    
    public function export(Request $request)
    {
        $type = $request->get('type', 'campaigns');
        $format = $request->get('format', 'csv');
        
        $data = [];
        
        switch ($type) {
            case 'campaigns':
                $data = Campaign::with(['primaryTemplate'])->get();
                break;
            case 'bloggers':
                $data = Blogger::get();
                break;
            case 'emails':
                $data = SentEmail::with(['blogger', 'campaign'])->limit(1000)->get();
                break;
            case 'quotes':
                $data = PriceQuote::with(['blogger', 'campaign'])->get();
                break;
        }
        
        return view('reports.export', compact('data', 'type', 'format'));
    }
    
    private function getDailyPerformance($days = 30)
    {
        $data = [];
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $start = now()->subDays($i)->startOfDay();
            $end = now()->subDays($i)->endOfDay();
            
            $data[$date] = [
                'sent' => SentEmail::whereBetween('created_at', [$start, $end])->count(),
                'replied' => SentEmail::whereBetween('replied_at', [$start, $end])->count(),
                'opened' => SentEmail::whereBetween('opened_at', [$start, $end])->count(),
                'quotes' => PriceQuote::whereBetween('created_at', [$start, $end])->count(),
            ];
            
            if ($data[$date]['sent'] > 0) {
                $data[$date]['reply_rate'] = round(($data[$date]['replied'] / $data[$date]['sent']) * 100, 2);
                $data[$date]['open_rate'] = round(($data[$date]['opened'] / $data[$date]['sent']) * 100, 2);
            } else {
                $data[$date]['reply_rate'] = 0;
                $data[$date]['open_rate'] = 0;
            }
        }
        
        return $data;
    }
    
    private function getDRDistribution()
    {
        return [
            '0-10' => Blogger::whereBetween('domain_rating', [0, 10])->count(),
            '11-20' => Blogger::whereBetween('domain_rating', [11, 20])->count(),
            '21-30' => Blogger::whereBetween('domain_rating', [21, 30])->count(),
            '31-40' => Blogger::whereBetween('domain_rating', [31, 40])->count(),
            '41-50' => Blogger::whereBetween('domain_rating', [41, 50])->count(),
            '51-60' => Blogger::whereBetween('domain_rating', [51, 60])->count(),
            '61-70' => Blogger::whereBetween('domain_rating', [61, 70])->count(),
            '71-80' => Blogger::whereBetween('domain_rating', [71, 80])->count(),
            '81-90' => Blogger::whereBetween('domain_rating', [81, 90])->count(),
            '91-100' => Blogger::whereBetween('domain_rating', [91, 100])->count(),
        ];
    }
    
    private function getPriceDistribution()
    {
        return [
            '0-50' => Blogger::whereBetween('guest_posting_price', [0, 50])->count(),
            '51-100' => Blogger::whereBetween('guest_posting_price', [51, 100])->count(),
            '101-200' => Blogger::whereBetween('guest_posting_price', [101, 200])->count(),
            '201-500' => Blogger::whereBetween('guest_posting_price', [201, 500])->count(),
            '501+' => Blogger::where('guest_posting_price', '>', 500)->count(),
            'no_price' => Blogger::where('guest_posting_price', 0)->count(),
        ];
    }
    
    private function getStatusColor($status)
    {
        return match($status) {
            'active' => 'success',
            'pending' => 'warning',
            'blacklisted' => 'danger',
            'unresponsive' => 'secondary',
            default => 'secondary',
        };
    }
    
    private function getEmailQualityColor($score)
    {
        if ($score >= 80) return 'success';
        if ($score >= 60) return 'warning';
        return 'danger';
    }
    
    private function getReplyRateColor($rate)
    {
        if ($rate >= 20) return 'success';
        if ($rate >= 10) return 'warning';
        return 'danger';
    }
}