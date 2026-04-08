<?php

 
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blogger;
use App\Models\PriceQuote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\BloggersExport;
use App\Imports\BloggersImport;

class BloggerController extends Controller
{
    public function index(Request $request)
    {
        $query = Blogger::withCount(['sentEmails', 'priceQuotes'])
            ->with(['sentEmails' => function($q) {
                $q->latest()->limit(1);
            }]);
        
        // Apply filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        if ($request->has('niche')) {
            $query->where('niche', $request->niche);
        }
        
        if ($request->has('min_dr')) {
            $query->where('domain_rating', '>=', $request->min_dr);
        }
        
        if ($request->has('max_dr')) {
            $query->where('domain_rating', '<=', $request->max_dr);
        }
        
        if ($request->has('min_traffic')) {
            $query->where('monthly_traffic', '>=', $request->min_traffic);
        }
        
        if ($request->has('max_traffic')) {
            $query->where('monthly_traffic', '<=', $request->max_traffic);
        }
        
        if ($request->has('country')) {
            $query->where('country', $request->country);
        }
        
        if ($request->has('language')) {
            $query->where('language', $request->language);
        }
        
        if ($request->has('has_price')) {
            if ($request->has_price === 'yes') {
                $query->where(function($q) {
                    $q->where('guest_posting_price', '>', 0)
                      ->orWhere('link_insertion_price', '>', 0)
                      ->orWhere('press_release_price', '>', 0);
                });
            } else {
                $query->where('guest_posting_price', 0)
                    ->where('link_insertion_price', 0)
                    ->where('press_release_price', 0);
            }
        }
        
        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('website', 'like', "%{$search}%")
                  ->orWhere('niche', 'like', "%{$search}%");
            });
        }
        
        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        
        // Paginate
        $perPage = $request->get('per_page', 20);
        $bloggers = $query->paginate($perPage);
        
        // Get stats
        $stats = [
            'total' => Blogger::count(),
            'active' => Blogger::where('status', 'active')->count(),
            'has_price' => Blogger::where('guest_posting_price', '>', 0)
                ->orWhere('link_insertion_price', '>', 0)
                ->orWhere('press_release_price', '>', 0)
                ->count(),
            'never_contacted' => Blogger::whereNull('last_contacted')->count(),
            'replied' => Blogger::where('reply_count', '>', 0)->count(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $bloggers,
            'stats' => $stats,
            'filters' => $request->all(),
        ]);
    }
    
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:bloggers,email',
            'website' => 'required|url|unique:bloggers,website',
            'domain_rating' => 'nullable|integer|min:0|max:100',
            'monthly_traffic' => 'nullable|integer|min:0',
            'niche' => 'required|string|max:100',
            'country' => 'nullable|string|size:2',
            'language' => 'nullable|string|size:2',
            'guest_posting_price' => 'nullable|numeric|min:0',
            'link_insertion_price' => 'nullable|numeric|min:0',
            'press_release_price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'notes' => 'nullable|string',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        // Check for duplicate website
        $websiteHash = md5($request->website);
        $duplicate = Blogger::where('website_hash', $websiteHash)->first();
        
        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => 'Blogger with this website already exists',
                'duplicate_id' => $duplicate->id
            ], 409);
        }
        
        $blogger = Blogger::create([
            'name' => $request->name,
            'email' => $request->email,
            'website' => $request->website,
            'website_hash' => $websiteHash,
            'domain_rating' => $request->domain_rating,
            'monthly_traffic' => $request->monthly_traffic,
            'niche' => $request->niche,
            'country' => $request->country,
            'language' => $request->language ?? 'en',
            'guest_posting_price' => $request->guest_posting_price,
            'link_insertion_price' => $request->link_insertion_price,
            'press_release_price' => $request->press_release_price,
            'currency' => $request->currency ?? 'USD',
            'notes' => $request->notes,
            'email_quality_score' => $this->calculateEmailQuality($request->email, $request->website),
        ]);
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->performedOn($blogger)
            ->log('created_blogger');
        
        return response()->json([
            'success' => true,
            'message' => 'Blogger created successfully',
            'data' => $blogger
        ], 201);
    }
    
    private function calculateEmailQuality(string $email, string $website): int
    {
        $score = 50; // Base score
        
        // Email validation
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $score += 20;
            
            // Check email domain matches website
            $emailDomain = substr(strrchr($email, "@"), 1);
            $websiteDomain = parse_url($website, PHP_URL_HOST);
            
            if ($emailDomain && $websiteDomain && str_contains($websiteDomain, $emailDomain)) {
                $score += 30;
            }
        }
        
        // Website validation
        if (filter_var($website, FILTER_VALIDATE_URL)) {
            $score += 10;
            
            // Check if website uses HTTPS
            if (str_starts_with($website, 'https://')) {
                $score += 10;
            }
        }
        
        return min(100, $score);
    }
    
    public function show(Request $request, Blogger $blogger)
    {
        $blogger->load([
            'sentEmails' => function($query) {
                $query->with(['campaign', 'template'])->latest()->limit(20);
            },
            'priceQuotes' => function($query) {
                $query->with(['campaign', 'sentEmail'])->latest();
            },
            'campaigns' => function($query) {
                $query->latest()->limit(10);
            }
        ]);
        
        // Get engagement stats
        $engagement = [
            'total_emails' => $blogger->sentEmails()->count(),
            'replied' => $blogger->sentEmails()->whereNotNull('replied_at')->count(),
            'opened' => $blogger->sentEmails()->whereNotNull('opened_at')->count(),
            'clicked' => $blogger->sentEmails()->whereNotNull('clicked_at')->count(),
            'last_contact' => $blogger->last_contacted,
            'reply_rate' => $blogger->reply_rate,
        ];
        
        // Get price history
        $priceHistory = PriceQuote::where('blogger_id', $blogger->id)
            ->where('intent', 'price_shared')
            ->where('confidence', 'high')
            ->orderBy('created_at')
            ->get(['guest_posting_price', 'link_insertion_price', 'press_release_price', 'created_at', 'currency']);
        
        return response()->json([
            'success' => true,
            'data' => $blogger,
            'engagement' => $engagement,
            'price_history' => $priceHistory,
        ]);
    }
    
    public function update(Request $request, Blogger $blogger)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:bloggers,email,' . $blogger->id,
            'website' => 'sometimes|required|url|unique:bloggers,website,' . $blogger->id,
            'domain_rating' => 'nullable|integer|min:0|max:100',
            'monthly_traffic' => 'nullable|integer|min:0',
            'niche' => 'sometimes|required|string|max:100',
            'country' => 'nullable|string|size:2',
            'language' => 'nullable|string|size:2',
            'guest_posting_price' => 'nullable|numeric|min:0',
            'link_insertion_price' => 'nullable|numeric|min:0',
            'press_release_price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'status' => 'sometimes|in:active,pending,blacklisted,unresponsive',
            'notes' => 'nullable|string',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        // Update website hash if website changed
        $data = $request->all();
        if ($request->has('website') && $request->website !== $blogger->website) {
            $data['website_hash'] = md5($request->website);
        }
        
        $blogger->update($data);
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->performedOn($blogger)
            ->withProperties($request->only(['guest_posting_price', 'link_insertion_price', 'press_release_price']))
            ->log('updated_blogger');
        
        return response()->json([
            'success' => true,
            'message' => 'Blogger updated successfully',
            'data' => $blogger
        ]);
    }
    
    public function destroy(Request $request, Blogger $blogger)
    {
        // Check if blogger has active campaigns
        $hasActiveCampaigns = $blogger->campaigns()
            ->whereIn('campaigns.status', ['running', 'scheduled'])
            ->exists();
        
        if ($hasActiveCampaigns) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete blogger with active campaigns'
            ], 400);
        }
        
        $blogger->delete();
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->log('deleted_blogger');
        
        return response()->json([
            'success' => true,
            'message' => 'Blogger deleted successfully'
        ]);
    }
    
    public function import(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'update_existing' => 'boolean',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        try {
            $import = new BloggersImport($request->user()->id, $request->update_existing ?? false);
            Excel::import($import, $request->file('file'));
            
            $results = $import->getResults();
            
            // Log activity
            activity()
                ->causedBy($request->user())
                ->withProperties($results)
                ->log('imported_bloggers');
            
            return response()->json([
                'success' => true,
                'message' => 'Import completed',
                'data' => $results
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function export(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'format' => 'nullable|in:xlsx,csv',
            'filters' => 'nullable|array',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }
        
        $format = $request->format ?? 'xlsx';
        $filename = 'bloggers_' . date('Y-m-d_H-i-s') . '.' . $format;
        
        // Log activity
        activity()
            ->causedBy($request->user())
            ->log('exported_bloggers');
        
        return Excel::download(new BloggersExport($request->filters ?? []), $filename);
    }
    
    public function stats(Request $request)
    {
        $stats = [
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
            'by_country' => Blogger::select('country', DB::raw('count(*) as count'))
                ->whereNotNull('country')
                ->groupBy('country')
                ->orderByDesc('count')
                ->limit(10)
                ->get(),
            'dr_distribution' => [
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
            ],
            'price_stats' => [
                'has_guest_posting_price' => Blogger::where('guest_posting_price', '>', 0)->count(),
                'has_link_insertion_price' => Blogger::where('link_insertion_price', '>', 0)->count(),
                'has_press_release_price' => Blogger::where('press_release_price', '>', 0)->count(),
                'average_guest_posting_price' => Blogger::where('guest_posting_price', '>', 0)->avg('guest_posting_price'),
                'average_link_insertion_price' => Blogger::where('link_insertion_price', '>', 0)->avg('link_insertion_price'),
                'average_press_release_price' => Blogger::where('press_release_price', '>', 0)->avg('press_release_price'),
            ],
            'engagement' => [
                'never_contacted' => Blogger::whereNull('last_contacted')->count(),
                'contacted_once' => Blogger::where('contact_count', 1)->count(),
                'contacted_multiple' => Blogger::where('contact_count', '>', 1)->count(),
                'has_replied' => Blogger::where('reply_count', '>', 0)->count(),
                'average_reply_rate' => Blogger::where('contact_count', '>', 0)->avg('reply_rate'),
            ],
        ];
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}