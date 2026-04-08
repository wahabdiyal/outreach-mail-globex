<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Blogger;
use App\Models\SentEmail;
use App\Models\PriceQuote;
use App\Models\GmailAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        try {
            $user = $request->user();

            // Basic stats - صحیح ڈیٹا structure
            $totalCampaigns = Campaign::where('user_id', $user->id)->count();
            $runningCampaigns = Campaign::where('user_id', $user->id)
                ->where('status', 'running')->count();
            $totalBloggers = Blogger::count();
            $emailsSentToday = SentEmail::whereDate('created_at', today())->count();
            $repliedToday = SentEmail::whereDate('replied_at', today())->count();
            $avgPrice = PriceQuote::where('intent', 'price_shared')
                ->where('confidence', 'high')
                ->avg('guest_posting_price') ?? 0;
            $quotesToday = PriceQuote::whereDate('created_at', today())->count();

            // User limits
            $userSettings = $user->settings['limits'] ?? [];
            $dailyEmailLimit = $userSettings['daily_email_limit'] ?? 500;
            $emailsRemaining = max(0, $dailyEmailLimit - $emailsSentToday);

            $stats = [
                'campaigns' => [
                    'total' => $totalCampaigns,
                    'running' => $runningCampaigns,
                ],
                'bloggers' => [
                    'total' => $totalBloggers,
                ],
                'emails' => [
                    'sent_today' => $emailsSentToday,
                    'replied_today' => $repliedToday,
                ],
                'quotes' => [
                    'average_price' => $avgPrice,
                    'today' => $quotesToday,
                ],
                'limits' => [
                    'daily' => $dailyEmailLimit,
                    'remaining' => $emailsRemaining,
                ],
            ];

            // Recent campaigns - صحیح data
            $recentCampaigns = Campaign::where('user_id', $user->id)
                ->with('sentEmails')
                ->withCount([
                    'sentEmails',
                    'sentEmails as replied_count' => function ($q) {
                        $q->whereNotNull('replied_at');
                    }
                ])
                ->latest()
                ->limit(5)
                ->get()
                ->map(function ($campaign) {
                    $totalEmails = $campaign->sent_emails_count ?? 0;
                    $repliedEmails = $campaign->replied_count ?? 0;

                    $campaign->progress_percentage = $totalEmails > 0 ?
                        round(($repliedEmails / $totalEmails) * 100) : 0;
                    $campaign->reply_rate = $totalEmails > 0 ?
                        round(($repliedEmails / $totalEmails) * 100) : 0;

                    $campaign->status_color = $this->getStatusColor($campaign->status);
                    $campaign->progress_color = $this->getProgressColor($campaign->progress_percentage);
                    $campaign->reply_rate_color = $this->getReplyRateColor($campaign->reply_rate);

                    return $campaign;
                });

            // Recent price quotes
            $recentQuotes = PriceQuote::with('blogger')
                ->where('confidence', 'high')
                ->latest()
                ->limit(5)
                ->get()
                ->map(function ($quote) {
                    $quote->intent_color = $this->getIntentColor($quote->intent);
                    return $quote;
                });

            // Gmail accounts status
            $gmailAccounts = GmailAccount::where('user_id', $user->id)
                ->where('is_active', true)
                ->get()
                ->map(function ($account) {
                    $account->health_color = $this->getHealthColor($account);
                    return $account;
                });

            // Chart data for last 7 days
            $chartData = $this->getChartData();

            return view('dashboard', compact(
                'stats',
                'recentCampaigns',
                'recentQuotes',
                'gmailAccounts',
                'chartData'
            ));
        } catch (\Exception $e) {
            Log::error('Dashboard error: ' . $e->getMessage());
            return back()->with('error', 'Failed to load dashboard');
        }
    }

    private function getStatusColor($status)
    {
        return match ($status) {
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

    private function getIntentColor($intent)
    {
        return match ($intent) {
            'price_shared', 'accepted' => 'success',
            'negotiate', 'asks_for_offer' => 'warning',
            'rejected' => 'danger',
            default => 'secondary',
        };
    }

    private function getHealthColor($account)
    {
        if (!$account->is_active) return 'secondary';
        if (!$account->is_verified) return 'warning';
        if ($account->daily_sent >= $account->daily_limit) return 'danger';
        if ($account->success_rate < 80) return 'warning';
        return 'success';
    }

    private function getChartData()
    {
        $labels = [];
        $sent = [];
        $replied = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $labels[] = $date->format('M d');

            $sent[] = SentEmail::whereBetween('created_at', [
                $date->copy()->startOfDay(),
                $date->copy()->endOfDay(),
            ])->count();

            $replied[] = SentEmail::whereBetween('replied_at', [
                $date->copy()->startOfDay(),
                $date->copy()->endOfDay(),
            ])
                ->whereNotNull('replied_at')
                ->count();
        }

        return [
            'labels' => $labels,
            'sent' => $sent,
            'replied' => $replied,
        ];
    }

    /**
     * API Endpoint for real-time updates
     */
    public function getStats(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'campaigns' => [
                'total' => Campaign::where('user_id', $user->id)->count(),
                'running' => Campaign::where('user_id', $user->id)
                    ->where('status', 'running')->count(),
            ],
            'bloggers' => [
                'total' => Blogger::count(),
            ],
            'emails' => [
                'sent_today' => SentEmail::whereDate('created_at', today())->count(),
                'replied_today' => SentEmail::whereDate('replied_at', today())->count(),
            ],
            'quotes' => [
                'average_price' => PriceQuote::where('intent', 'price_shared')
                        ->where('confidence', 'high')
                        ->avg('guest_posting_price') ?? 0,
                'today' => PriceQuote::whereDate('created_at', today())->count(),
            ],
            'notifications' => 0, // آپ کی notification logic یہاں شامل کریں
        ]);
    }
}
