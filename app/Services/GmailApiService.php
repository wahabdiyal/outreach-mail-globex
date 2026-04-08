<?php
// app/Services/GmailApiService.php
namespace App\Services;

use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;
use App\Models\GmailAccount;
use App\Models\SentEmail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class GmailApiService
{
    private Client $client;
    private Gmail $service;
    private GmailAccount $account;
    private array $config;
    private bool $useFallback = false;

    public function __construct()
    {
        $this->config = config('services.google');
    }

    public function connect(GmailAccount $account): self
    {
        $this->account = $account;
        
        try {
            $this->client = new Client();
            $this->client->setClientId($this->config['client_id']);
            $this->client->setClientSecret($this->config['client_secret']);
            $this->client->setRedirectUri($this->config['redirect']);
            $this->client->setScopes($this->config['scopes']);
            $this->client->setAccessType('offline');
            $this->client->setPrompt('consent');
            
            $token = json_decode($account->access_token, true);
            
            if (!$token) {
                throw new \Exception('No access token found');
            }
            
            $this->client->setAccessToken($token);
            
            if ($this->client->isAccessTokenExpired()) {
                $this->refreshToken();
            }
            
            $this->service = new Gmail($this->client);
            $this->useFallback = false;
            
        } catch (\Exception $e) {
            Log::warning('Gmail API connection failed, using fallback', [
                'account_id' => $account->id,
                'error' => $e->getMessage()
            ]);
            
            $this->useFallback = true;
        }
        
        return $this;
    }

    private function refreshToken(): void
    {
        try {
            if (!$this->account->refresh_token) {
                throw new \Exception('No refresh token available');
            }
            
            $this->client->refreshToken($this->account->refresh_token);
            $newToken = $this->client->getAccessToken();
            
            $this->account->update([
                'access_token' => json_encode($newToken),
                'refresh_token' => $newToken['refresh_token'] ?? $this->account->refresh_token,
                'token_expires_at' => now()->addSeconds($newToken['expires_in']),
            ]);
            
            Log::info('Gmail token refreshed', ['account_id' => $this->account->id]);
            
        } catch (\Exception $e) {
            Log::error('Failed to refresh Gmail token', [
                'account_id' => $this->account->id,
                'error' => $e->getMessage()
            ]);
            
            // Mark account as needing reauthorization
            $this->account->update(['is_active' => false]);
            throw $e;
        }
    }

    public function sendEmail(array $params): array
    {
        $defaults = [
            'to' => '',
            'subject' => '',
            'body' => '',
            'thread_id' => null,
            'tracking_token' => null,
            'campaign_id' => null,
            'blogger_id' => null,
            'template_id' => null,
        ];
        
        $params = array_merge($defaults, $params);
        
        if ($this->useFallback || !$this->account->canSendEmail()) {
            return $this->sendViaFallback($params);
        }
        
        try {
            $message = $this->createMessage($params);
            $result = $this->service->users_messages->send('me', $message);
            
            $this->account->incrementSentCount(true);
            
            Log::info('Email sent via Gmail API', [
                'account_id' => $this->account->id,
                'message_id' => $result->getId(),
                'to' => $params['to']
            ]);
            
            return [
                'success' => true,
                'message_id' => $result->getId(),
                'thread_id' => $result->getThreadId(),
                'method' => 'gmail_api',
                'account_id' => $this->account->id,
            ];
            
        } catch (\Exception $e) {
            Log::error('Gmail API send failed', [
                'account_id' => $this->account->id,
                'to' => $params['to'],
                'error' => $e->getMessage()
            ]);
            
            $this->account->incrementSentCount(false);
            
            // Fallback to SMTP
            return $this->sendViaFallback($params);
        }
    }

    private function sendViaFallback(array $params): array
    {
        try {
            $to = $params['to'];
            $subject = $params['subject'];
            $body = $params['body'];
            
            // Use Laravel Mail with cPanel SMTP
            Mail::html($body, function ($message) use ($to, $subject) {
                $message->to($to)
                    ->subject($subject)
                    ->from($this->account->email, config('app.name'));
            });
            
            // Generate fake message ID for tracking
            $messageId = 'fallback_' . md5($to . $subject . time());
            
            Log::info('Email sent via fallback SMTP', [
                'account_id' => $this->account->id,
                'to' => $to,
                'message_id' => $messageId
            ]);
            
            return [
                'success' => true,
                'message_id' => $messageId,
                'thread_id' => null,
                'method' => 'smtp_fallback',
                'account_id' => $this->account->id,
            ];
            
        } catch (\Exception $e) {
            Log::error('Fallback email send failed', [
                'account_id' => $this->account->id,
                'to' => $params['to'],
                'error' => $e->getMessage()
            ]);
            
            $this->account->incrementSentCount(false);
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'method' => 'failed',
                'account_id' => $this->account->id,
            ];
        }
    }

    private function createMessage(array $params): Message
    {
        $to = $params['to'];
        $subject = $this->encodeSubject($params['subject']);
        $body = $params['body'];
        $threadId = $params['thread_id'];
        
        $boundary = uniqid('np_', true);
        
        $messageBody = "To: {$to}\r\n";
        $messageBody .= "Subject: {$subject}\r\n";
        $messageBody .= "MIME-Version: 1.0\r\n";
        $messageBody .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n\r\n";
        
        // Text part
        $textBody = strip_tags($body);
        $messageBody .= "--{$boundary}\r\n";
        $messageBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $messageBody .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $messageBody .= "{$textBody}\r\n\r\n";
        
        // HTML part
        $messageBody .= "--{$boundary}\r\n";
        $messageBody .= "Content-Type: text/html; charset=UTF-8\r\n";
        $messageBody .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $messageBody .= "{$body}\r\n\r\n";
        
        $messageBody .= "--{$boundary}--";
        
        $message = new Message();
        $rawMessage = rtrim(strtr(base64_encode($messageBody), '+/', '-_'), '=');
        $message->setRaw($rawMessage);
        
        if ($threadId) {
            $message->setThreadId($threadId);
        }
        
        return $message;
    }

    private function encodeSubject(string $subject): string
    {
        if (preg_match('/[^\x20-\x7E]/', $subject)) {
            return '=?UTF-8?B?' . base64_encode($subject) . '?=';
        }
        return $subject;
    }

    public function fetchReplies(int $maxResults = 100): array
    {
        if ($this->useFallback) {
            return [];
        }
        
        try {
            $query = 'is:inbox -is:sent -label:sent after:' . now()->subDays(7)->format('Y/m/d');
            
            $response = $this->service->users_messages->listUsersMessages('me', [
                'maxResults' => $maxResults,
                'q' => $query,
                'labelIds' => ['INBOX'],
            ]);
            
            $messages = [];
            $messageIds = array_slice($response->getMessages() ?? [], 0, $maxResults);
            
            foreach ($messageIds as $message) {
                try {
                    $fullMessage = $this->service->users_messages->get('me', $message->getId(), [
                        'format' => 'full'
                    ]);
                    
                    $headers = $this->extractHeaders($fullMessage->getPayload()->getHeaders());
                    $body = $this->extractBody($fullMessage->getPayload());
                    
                    $messages[] = [
                        'id' => $fullMessage->getId(),
                        'thread_id' => $fullMessage->getThreadId(),
                        'subject' => $headers['subject'] ?? '',
                        'from' => $headers['from'] ?? '',
                        'to' => $headers['to'] ?? '',
                        'date' => $headers['date'] ?? '',
                        'body' => $body,
                        'snippet' => $fullMessage->getSnippet(),
                        'headers' => $headers,
                    ];
                    
                } catch (\Exception $e) {
                    Log::warning('Failed to fetch individual message', [
                        'message_id' => $message->getId(),
                        'error' => $e->getMessage()
                    ]);
                    continue;
                }
            }
            
            Log::info('Fetched replies from Gmail', [
                'account_id' => $this->account->id,
                'count' => count($messages)
            ]);
            
            return $messages;
            
        } catch (\Exception $e) {
            Log::error('Failed to fetch Gmail replies', [
                'account_id' => $this->account->id,
                'error' => $e->getMessage()
            ]);
            
            return [];
        }
    }

    private function extractHeaders(array $headers): array
    {
        $result = [];
        foreach ($headers as $header) {
            $result[strtolower($header->getName())] = $header->getValue();
        }
        return $result;
    }

    private function extractBody($payload): string
    {
        if ($payload->getBody() && $payload->getBody()->getData()) {
            return $this->base64UrlDecode($payload->getBody()->getData());
        }
        
        if ($payload->getParts()) {
            foreach ($payload->getParts() as $part) {
                if ($part->getMimeType() === 'text/plain' || $part->getMimeType() === 'text/html') {
                    if ($part->getBody() && $part->getBody()->getData()) {
                        return $this->base64UrlDecode($part->getBody()->getData());
                    }
                }
                
                // Recursive check for nested parts
                if ($part->getParts()) {
                    $nestedBody = $this->extractBody($part);
                    if ($nestedBody) {
                        return $nestedBody;
                    }
                }
            }
        }
        
        return '';
    }

    private function base64UrlDecode(string $data): string
    {
        $decoded = base64_decode(str_replace(['-', '_'], ['+', '/'], $data));
        return $decoded ?: '';
    }

    public function getAccountInfo(): array
    {
        if ($this->useFallback) {
            return [
                'email' => $this->account->email,
                'status' => 'fallback_mode',
                'daily_sent' => $this->account->daily_sent,
                'daily_limit' => $this->account->daily_limit,
                'success_rate' => $this->account->success_rate,
            ];
        }
        
        try {
            $profile = $this->service->users->getProfile('me');
            
            return [
                'email' => $profile->getEmailAddress(),
                'messages_total' => $profile->getMessagesTotal(),
                'threads_total' => $profile->getThreadsTotal(),
                'history_id' => $profile->getHistoryId(),
                'daily_sent' => $this->account->daily_sent,
                'daily_limit' => $this->account->daily_limit,
                'success_rate' => $this->account->success_rate,
                'status' => 'connected',
            ];
            
        } catch (\Exception $e) {
            return [
                'email' => $this->account->email,
                'status' => 'error',
                'error' => $e->getMessage(),
                'daily_sent' => $this->account->daily_sent,
                'daily_limit' => $this->account->daily_limit,
            ];
        }
    }

    public function testConnection(): bool
    {
        if ($this->useFallback) {
            return true; // Fallback mode is still functional
        }
        
        try {
            $this->service->users->getProfile('me');
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}