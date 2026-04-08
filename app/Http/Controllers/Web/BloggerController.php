<?php 
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Blogger;
use App\Models\EmailTemplate;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\BloggersExport;
use App\Imports\BloggersImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BloggerController extends Controller
{
    public function index(Request $request)
    {
        $query = Blogger::withCount(['sentEmails', 'priceQuotes']);
        
        // Apply filters
        $this->applyFilters($query, $request);
        
        // Get sort parameters
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        $query->orderBy($sortBy, $sortOrder);
        
        $bloggers = $query->paginate(20)->appends($request->all());
        
        // Add computed properties
        foreach ($bloggers as $blogger) {
            $blogger->status_color = $this->getStatusColor($blogger->status);
            $blogger->email_quality_color = $this->getEmailQualityColor($blogger->email_quality_score);
            $blogger->reply_rate_color = $this->getReplyRateColor($blogger->reply_rate);
        }
        
        // Get stats
        $stats = [
            'total' => Blogger::count(),
            'active' => Blogger::where('status', 'active')->count(),
            'blacklisted' => Blogger::where('status', 'blacklisted')->count(),
            'has_price' => Blogger::where('guest_posting_price', '>', 0)
                ->orWhere('link_insertion_price', '>', 0)
                ->orWhere('press_release_price', '>', 0)
                ->count(),
        ];
        
        $templates = EmailTemplate::where('user_id', Auth::id())
            ->orWhere('is_default', true)
            ->where('is_active', true)
            ->get();
        
        $niches = Blogger::distinct('niche')->whereNotNull('niche')->pluck('niche');
        
        return view('bloggers.index', compact('bloggers', 'stats', 'templates', 'niches'));
    }
    
    public function blacklisted()
    {
        return $this->index(request()->merge(['status' => 'blacklisted']));
    }
    
    public function create()
    {
        $countries = config('countries', []);
        $niches = Blogger::distinct('niche')->whereNotNull('niche')->pluck('niche');
        
        return view('bloggers.create', compact('countries', 'niches'));
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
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
        
//        $validated['website_hash'] = md5($validated['website']);
        $validated['email_quality_score'] = $this->calculateEmailQuality($validated['email'], $validated['website']);
        
        Blogger::create($validated);
        
        return redirect()->route('bloggers.index')
            ->with('success', 'Blogger created successfully!');
    }
    
    public function show(Blogger $blogger)
    {
        $blogger->load([
            'sentEmails' => function($q) {
                $q->with(['campaign', 'template'])->latest();
            },
            'priceQuotes' => function($q) {
                $q->with(['campaign', 'sentEmail'])->latest();
            },
            'campaigns' => function($q) {
                $q->latest()->limit(10);
            }
        ]);
        
        $engagement = [
            'total_emails' => $blogger->sentEmails()->count(),
            'replied' => $blogger->sentEmails()->whereNotNull('replied_at')->count(),
            'opened' => $blogger->sentEmails()->whereNotNull('opened_at')->count(),
            'clicked' => $blogger->sentEmails()->whereNotNull('clicked_at')->count(),
            'last_contact' => $blogger->last_contacted,
            'reply_rate' => $blogger->reply_rate,
        ];
        
        return view('bloggers.show', compact('blogger', 'engagement'));
    }
    
    public function edit(Blogger $blogger)
    {
        $countries = config('countries', []);
        $niches = Blogger::distinct('niche')->whereNotNull('niche')->pluck('niche');
        
        return view('bloggers.edit', compact('blogger', 'countries', 'niches'));
    }
    
    public function update(Request $request, Blogger $blogger)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:bloggers,email,' . $blogger->id,
            'website' => 'required|url|unique:bloggers,website,' . $blogger->id,
            'domain_rating' => 'nullable|integer|min:0|max:100',
            'monthly_traffic' => 'nullable|integer|min:0',
            'niche' => 'required|string|max:100',
            'country' => 'nullable|string|size:2',
            'language' => 'nullable|string|size:2',
            'guest_posting_price' => 'nullable|numeric|min:0',
            'link_insertion_price' => 'nullable|numeric|min:0',
            'press_release_price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'status' => 'required|in:active,pending,blacklisted,unresponsive',
            'notes' => 'nullable|string',
        ]);
        
        if ($request->website !== $blogger->website) {
            $validated['website_hash'] = md5($request->website);
        }
        
        $blogger->update($validated);
        
        return redirect()->route('bloggers.show', $blogger)
            ->with('success', 'Blogger updated successfully!');
    }
    
    public function destroy(Blogger $blogger)
    {
        if ($blogger->campaigns()->whereIn('status', ['running', 'scheduled'])->exists()) {
            return back()->with('error', 'Cannot delete blogger with active campaigns.');
        }
        
        $blogger->delete();
        
        return redirect()->route('bloggers.index')
            ->with('success', 'Blogger deleted successfully!');
    }
    
    public function importForm()
    {
        return view('bloggers.import');
    }
    
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'update_existing' => 'boolean',
        ]);
        
        try {
            $import = new BloggersImport($request->update_existing ?? false);
            Excel::import($import, $request->file('file'));
            
            $results = $import->getResults();
            
            $message = "Import completed: {$results['imported']} imported, " .
                      "{$results['updated']} updated, " .
                      "{$results['skipped']} skipped.";
            
            return redirect()->route('bloggers.index')
                ->with('success', $message);
            
        } catch (\Exception $e) {
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
    
    public function export(Request $request)
    {
        $filters = $request->all();
        return Excel::download(new BloggersExport($filters), 'bloggers_' . date('Y-m-d') . '.xlsx');
    }
    
    private function applyFilters($query, $request)
    {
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
        
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('website', 'like', "%{$search}%")
                  ->orWhere('niche', 'like', "%{$search}%");
            });
        }
    }
    
    private function calculateEmailQuality($email, $website)
    {
        $score = 50;
        
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $score += 20;
            
            $emailDomain = substr(strrchr($email, "@"), 1);
            $websiteDomain = parse_url($website, PHP_URL_HOST);
            
            if ($emailDomain && $websiteDomain && str_contains($websiteDomain, $emailDomain)) {
                $score += 30;
            }
        }
        
        if (filter_var($website, FILTER_VALIDATE_URL)) {
            $score += 10;
            
            if (str_starts_with($website, 'https://')) {
                $score += 10;
            }
        }
        
        return min(100, $score);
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