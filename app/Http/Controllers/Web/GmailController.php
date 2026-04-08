<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GmailAccount;
use App\Models\Blogger;
use App\Models\EmailTemplate;
use App\Services\GmailApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class GmailController extends Controller
{
    public function index()
    {
        $accounts = GmailAccount::where('user_id', Auth::id())->latest()->get();
        
        foreach ($accounts as $account) {
            $account->health_status = $this->getHealthStatus($account);
            $account->health_color = $this->getHealthColor($account->health_status);
        }
        
        return view('gmail.index', compact('accounts'));
    }
    
    public function create()
    {
        return view('gmail.create');
    }
    
    public function store(Request $request)
    {
        // This is handled by the OAuth callback
        return redirect()->route('gmail.auth.url');
    }
    
    public function show(GmailAccount $account)
    {
//        $this->authorize('view', $account);
        
        $gmailService = new GmailApiService();
        $gmailService->connect($account);
        
        $accountInfo = $gmailService->getAccountInfo();
        $account->health_status = $this->getHealthStatus($account);
        $account->health_color = $this->getHealthColor($account->health_status);
        
        return view('gmail.show', compact('account', 'accountInfo'));
    }
    
    public function destroy(GmailAccount $account)
    {
        $this->authorize('delete', $account);
        
        $account->delete();
        
        return redirect()->route('gmail.accounts.index')
            ->with('success', 'Gmail account disconnected successfully!');
    }
    
    public function getAuthUrl()
    {
        $client = new \Google\Client();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setRedirectUri(config('services.google.redirect'));
        $client->setScopes(config('services.google.scopes'));
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        
        $authUrl = $client->createAuthUrl();
        
        return redirect()->away($authUrl);
    }
    
    public function handleCallback(Request $request)
    {

        $client = new \Google\Client();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setRedirectUri(config('services.google.redirect'));
        
        try {
            $token = $client->fetchAccessTokenWithAuthCode($request->code);

            if (isset($token['error'])) {
                throw new \Exception('Authentication failed: ' . $token['error']);
            }
            
            $client->setAccessToken($token);
            
            // Get user info
            $oauth2 = new \Google\Service\Oauth2($client);
        $userInfo = $oauth2->userinfo->get();
            // Save account
            $account = GmailAccount::updateOrCreate(
                [
                    'email' => $userInfo->email,
                    'user_id' => Auth::id(),
                ],
                [
                    'label' => $userInfo->name ?? $userInfo->email,
                    'access_token' => json_encode($token),
                    'refresh_token' => $token['refresh_token'] ?? null,
                    'token_expires_at' => isset($token['expires_in']) 
                        ? now()->addSeconds($token['expires_in'])
                        : null,
                    'is_active' => true,
                    'is_verified' => true,
                    'verified_at' => now(),
                ]
            );
            
            return redirect()->route('gmail.accounts.show', $account)
                ->with('success', 'Gmail account connected successfully!');
            
        } catch (\Exception $e) {
            return redirect()->route('gmail.accounts.index')
                ->with('error', 'Failed to connect Gmail account: ' . $e->getMessage());
        }
    }

    public function testConnection(GmailAccount $account)
    {
        try {
            $gmailService = new GmailApiService();
            $gmailService->connect($account);

            $isConnected = $gmailService->testConnection();

            if ($isConnected) {

                if (request()->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Connection test successful!',
                    ]);
                }

                return back()->with('success', 'Connection test successful!');
            }

            // Connection failed
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Connection test failed.',
                ], 422);
            }

            return back()->with('error', 'Connection test failed.');

        } catch (\Exception $e) {

            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Connection test failed: ' . $e->getMessage());
        }
    }

    public function refreshToken(GmailAccount $account)
    {
        try {
            $gmailService = new GmailApiService();
            $gmailService->connect($account);

            // ✅ Success
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Token refreshed successfully!',
                ]);
            }

            return back()->with('success', 'Token refreshed successfully!');

        } catch (\Exception $e) {

            // ❌ Error
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to refresh token: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Failed to refresh token: ' . $e->getMessage());
        }
    }


    public function verifyAccount(GmailAccount $account)
    {
        $this->authorize('update', $account);
        
        try {
            $gmailService = new GmailApiService();
            $gmailService->connect($account);
            
            $account->markAsVerified();
            
            return back()->with('success', 'Account verified successfully!');
            
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to verify account: ' . $e->getMessage());
        }
    }
    
    public function health()
    {

        $accounts = GmailAccount::where('user_id', Auth::id())->get();
        
        foreach ($accounts as $account) {
            $account->health_status = $this->getHealthStatus($account);
            $account->health_color = $this->getHealthColor($account->health_status);
            $account->remaining_limit = $account->getRemainingDailyLimit();
        }
        
        $stats = [
            'total' => $accounts->count(),
            'active' => $accounts->where('is_active', true)->count(),
            'verified' => $accounts->where('is_verified', true)->count(),
            'healthy' => $accounts->where('health_status', 'healthy')->count(),
            'limit_reached' => $accounts->where('health_status', 'limit_reached')->count(),
        ];
        
        return view('gmail.health', compact('accounts', 'stats'));
    }
    
    private function getHealthStatus($account)
    {
        if (!$account->is_active) return 'inactive';
        if (!$account->is_verified) return 'unverified';
        if ($account->daily_sent >= $account->daily_limit) return 'limit_reached';
        if ($account->token_expires_at && $account->token_expires_at < now()->addHours(1)) return 'token_expiring';
        if ($account->success_rate < 80) return 'poor_performance';
        return 'healthy';
    }
    
    private function getHealthColor($status)
    {
        return match($status) {
            'healthy' => 'success',
            'limit_reached' => 'warning',
            'token_expiring' => 'warning',
            'poor_performance' => 'warning',
            'unverified' => 'secondary',
            'inactive' => 'danger',
            default => 'secondary',
        };
    }

    public function quickSendEmail(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'template_id' => 'required|exists:email_templates,id', // Assuming you have templates stored
            'blogger_id' => 'required|exists:bloggers,id', // Assuming you have templates stored
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
            'scheduled_for' => 'nullable|date',
        ]);

        $blogger = Blogger::find($request->blogger_id);
        $gmailAccount = GmailAccount::where('user_id', Auth::id())->first();

        $template = EmailTemplate::find($request->template_id);

//        if($template){
//            $body = $template->body;
//        }else{
            $body = $request->content;
//        } 
        $validator = Validator::make(
            ['email' => $blogger->email ?? null],
            ['email' => 'required|email:rfc,dns']
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid recipient email address.',
            ], 422);
        }


        if (!$gmailAccount || !$gmailAccount->is_verified) {
            return response()->json(['success' => false, 'message' => 'You need to connect and verify a Gmail account first.'], 422);
        }

        $gmailService = new GmailApiService();
        $gmailService->connect($gmailAccount);

        // Prepare the email parameters
        $params = [
            'to' => $blogger->email, // You can modify this to get the recipient from the request
            'subject' => $request->subject,
            'body' => $body,
            'scheduled_for' => $request->scheduled_for, // Handle scheduled sending logic if needed
        ];

        $result = $gmailService->sendEmail($params);

        if ($result['success']) {
            return response()->json(['success' => true, 'message' => 'Email sent successfully!']);
        } else {
            return response()->json(['success' => false, 'message' => 'Failed to send email: ' . $result['error']], 500);
        }
    }

}