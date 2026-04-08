<?php

namespace App\Http\Controllers;

use App\Models\SentEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class WebhookController extends Controller
{
    public function trackOpen(Request $request, string $token)
    {
        try {
            $email = SentEmail::where('tracking_token', $token)->first();
            
            if (!$email) {
                Log::warning('Tracking token not found', ['token' => $token]);
                return response()->file(public_path('pixel.png'));
            }
            
            // Prevent multiple counts from same IP within 1 hour
            $cacheKey = 'email_open_' . $token . '_' . $request->ip();
            
            if (!Cache::has($cacheKey)) {
                $email->markAsOpened();
                Cache::put($cacheKey, true, now()->addHour());
                
                Log::info('Email opened tracked', [
                    'email_id' => $email->id,
                    'blogger_id' => $email->blogger_id,
                    'campaign_id' => $email->campaign_id,
                ]);
            }
            
            // Return transparent pixel
            return response()->file(public_path('pixel.png'));
            
        } catch (\Exception $e) {
            Log::error('Failed to track email open', [
                'token' => $token,
                'error' => $e->getMessage()
            ]);
            
            return response()->file(public_path('pixel.png'));
        }
    }
    
    public function trackClick(Request $request, string $token)
    {
        try {
            $email = SentEmail::where('tracking_token', $token)->first();
            
            if (!$email) {
                Log::warning('Tracking token not found for click', ['token' => $token]);
                return redirect()->to('/');
            }
            
            $originalUrl = urldecode($request->get('url'));
            
            if (!$originalUrl) {
                return redirect()->to('/');
            }
            
            // Prevent multiple counts from same IP within 1 hour
            $cacheKey = 'email_click_' . $token . '_' . $request->ip();
            
            if (!Cache::has($cacheKey)) {
                $email->markAsClicked();
                Cache::put($cacheKey, true, now()->addHour());
                
                Log::info('Email click tracked', [
                    'email_id' => $email->id,
                    'blogger_id' => $email->blogger_id,
                    'campaign_id' => $email->campaign_id,
                    'url' => $originalUrl,
                ]);
            }
            
            return redirect()->to($originalUrl);
            
        } catch (\Exception $e) {
            Log::error('Failed to track email click', [
                'token' => $token,
                'error' => $e->getMessage()
            ]);
            
            return redirect()->to('/');
        }
    }
    
    public function unsubscribe(Request $request)
    {
        try {
            $encryptedEmail = $request->get('email');
            
            if (!$encryptedEmail) {
                return view('unsubscribe.invalid');
            }
            
            $email = decrypt($encryptedEmail);
            
            // Find blogger
            $blogger = \App\Models\Blogger::where('email', $email)->first();
            
            if (!$blogger) {
                return view('unsubscribe.invalid');
            }
            
            // Update blogger status
            $blogger->update(['status' => 'blacklisted']);
            
            // Add to blacklist
            \App\Models\Blacklist::create([
                'email' => $email,
                'domain' => parse_url($blogger->website, PHP_URL_HOST),
                'type' => 'unsubscribe',
                'reason' => 'User unsubscribed via link',
                'added_by' => null,
            ]);
            
            Log::info('User unsubscribed', ['email' => $email, 'blogger_id' => $blogger->id]);
            
            return view('unsubscribe.success');
            
        } catch (\Exception $e) {
            Log::error('Unsubscribe failed', [
                'encrypted_email' => $request->get('email'),
                'error' => $e->getMessage()
            ]);
            
            return view('unsubscribe.error');
        }
    }
    
    public function handleBounce(Request $request)
    {
        // Handle bounce notifications from email service
        $data = $request->all();
        
        Log::info('Email bounce received', $data);
        
        // Extract email from bounce data
        $email = $this->extractEmailFromBounce($data);
        
        if ($email) {
            // Find sent email
            $sentEmail = SentEmail::whereHas('blogger', function($query) use ($email) {
                $query->where('email', $email);
            })->latest()->first();
            
            if ($sentEmail) {
                $sentEmail->markAsBounced();
            }
            
            // Add to blacklist
            \App\Models\Blacklist::create([
                'email' => $email,
                'type' => 'bounce',
                'reason' => 'Email bounced',
                'metadata' => $data,
            ]);
        }
        
        return response()->json(['success' => true]);
    }
    
    private function extractEmailFromBounce(array $data): ?string
    {
        // Implement bounce email extraction logic
        // This depends on your email service provider
        
        if (isset($data['email'])) {
            return $data['email'];
        }
        
        if (isset($data['recipient'])) {
            return $data['recipient'];
        }
        
        if (isset($data['Message']['mail']['destination'][0])) {
            return $data['Message']['mail']['destination'][0];
        }
        
        return null;
    }
}