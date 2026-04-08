<?php
// app/Http\Controllers\Web\QuoteController.php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PriceQuote;
use Illuminate\Http\Request;

class QuoteController extends Controller
{
    public function index(Request $request)
    {
        $query = PriceQuote::with(['blogger', 'campaign', 'sentEmail']);
        
        if ($request->has('intent')) {
            $query->where('intent', $request->intent);
        }
        
        if ($request->has('confidence')) {
            $query->where('confidence', $request->confidence);
        }
        
        if ($request->has('is_verified')) {
            $query->where('is_verified', $request->is_verified == 'yes');
        }
        
        $quotes = $query->latest()->paginate(20);
        
        foreach ($quotes as $quote) {
            $quote->intent_color = $this->getIntentColor($quote->intent);
            $quote->intent_icon = $this->getIntentIcon($quote->intent);
            $quote->confidence_icon = $this->getConfidenceIcon($quote->confidence);
        }
        
        $stats = [
            'total' => PriceQuote::count(),
            'verified' => PriceQuote::where('is_verified', true)->count(),
            'unverified' => PriceQuote::where('is_verified', false)->count(),
            'average_price' => PriceQuote::where('intent', 'price_shared')
                ->where('confidence', 'high')
                ->avg('guest_posting_price') ?? 0,
        ];
        
        return view('quotes.index', compact('quotes', 'stats'));
    }
    
    public function verified()
    {
        return $this->index(request()->merge(['is_verified' => 'yes']));
    }
    
    public function unverified()
    {
        return $this->index(request()->merge(['is_verified' => 'no']));
    }
    
    public function show(PriceQuote $quote)
    {
        $quote->load(['blogger', 'campaign', 'sentEmail', 'verifier']);
        
        $quote->intent_color = $this->getIntentColor($quote->intent);
        $quote->intent_icon = $this->getIntentIcon($quote->intent);
        $quote->confidence_icon = $this->getConfidenceIcon($quote->confidence);
        
        return view('quotes.show', compact('quote'));
    }
    
    public function destroy(PriceQuote $quote)
    {
        $quote->delete();
        
        return back()->with('success', 'Price quote deleted successfully!');
    }
    
    public function verify(Request $request, PriceQuote $quote)
    {
        $request->validate([
            'verify_prices' => 'required|array',
        ]);
        
        $quote->verify(auth()->user(), $request->verify_prices);
        
        return back()->with('success', 'Price quote verified successfully!');
    }
    
    public function markAsNegotiated(PriceQuote $quote)
    {
        $quote->markAsNegotiated();
        
        return back()->with('success', 'Price quote marked as negotiated!');
    }
    
    public function reports()
    {
        $stats = [
            'total_quotes' => PriceQuote::count(),
            'price_shared' => PriceQuote::where('intent', 'price_shared')->count(),
            'average_price' => PriceQuote::where('intent', 'price_shared')->avg('guest_posting_price') ?? 0,
            'by_intent' => PriceQuote::select('intent', \DB::raw('count(*) as count'))
                ->groupBy('intent')
                ->get()
                ->pluck('count', 'intent'),
            'by_confidence' => PriceQuote::select('confidence', \DB::raw('count(*) as count'))
                ->groupBy('confidence')
                ->get()
                ->pluck('count', 'confidence'),
            'price_range' => [
                '0-50' => PriceQuote::where('guest_posting_price', '<=', 50)->count(),
                '51-100' => PriceQuote::whereBetween('guest_posting_price', [51, 100])->count(),
                '101-200' => PriceQuote::whereBetween('guest_posting_price', [101, 200])->count(),
                '201-500' => PriceQuote::whereBetween('guest_posting_price', [201, 500])->count(),
                '501+' => PriceQuote::where('guest_posting_price', '>', 500)->count(),
            ],
        ];
        
        return view('quotes.reports', compact('stats'));
    }
    
    private function getIntentColor($intent)
    {
        return match($intent) {
            'price_shared', 'accepted' => 'success',
            'negotiate', 'asks_for_offer' => 'warning',
            'rejected' => 'danger',
            default => 'secondary',
        };
    }
    
    private function getIntentIcon($intent)
    {
        return match($intent) {
            'price_shared' => 'dollar-sign',
            'asks_for_offer' => 'question-circle',
            'negotiate' => 'handshake',
            'accepted' => 'check-circle',
            'rejected' => 'times-circle',
            default => 'info-circle',
        };
    }
    
    private function getConfidenceIcon($confidence)
    {
        return match($confidence) {
            'high' => 'check-circle',
            'medium' => 'exclamation-circle',
            'low' => 'question-circle',
            default => 'info-circle',
        };
    }
}