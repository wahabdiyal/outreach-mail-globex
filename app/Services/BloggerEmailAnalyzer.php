<?php
// app/Services/BloggerEmailAnalyzer.php
namespace App\Services;

use App\Models\Blogger;
use App\Models\SentEmail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BloggerEmailAnalyzer
{
    private array $currencyRates = [
        'USD' => 1,
        'EUR' => 1.10,
        'GBP' => 1.27,
        'INR' => 0.012,
        'AUD' => 0.66,
        'CAD' => 0.74,
        'JPY' => 0.0068,
        'CNY' => 0.14,
        'RUB' => 0.011,
        'BRL' => 0.20,
    ];

    private array $serviceKeywords = [
        'guest_posting' => ['guest post', 'guest article', 'guest content', 'guest blog', 'write for us'],
        'link_insertion' => ['link insertion', 'link placement', 'backlink', 'dofollow link', 'nofollow link'],
        'press_releases' => ['press release', 'pr', 'news release', 'media release'],
    ];

    public function analyze(string $emailContent, ?SentEmail $relatedEmail = null): array
    {
        try {
            // Clean and normalize
            $content = $this->normalizeContent($emailContent);
            
            // Check for irrelevance
            if ($this->isIrrelevant($content)) {
                return $this->buildResponse('irrelevant', [], 'low', false, $content);
            }
            
            // Classify intent
            $intent = $this->classifyIntent($content);
            
            // Extract services and prices
            $services = $this->extractServicesAndPrices($content, $intent);
            
            // Determine acceptance
            $accepted = $this->isAccepted($content, $intent);
            
            // Calculate confidence
            $confidence = $this->calculateConfidence($content, $intent, $services);
            
            // Check for negotiation
            $isNegotiated = $this->isNegotiation($content, $intent);
            
            // Extract additional data
            $extractedData = $this->extractAdditionalData($content);
            
            return $this->buildResponse(
                $intent, 
                $services, 
                $confidence, 
                $accepted, 
                $content,
                $isNegotiated,
                $extractedData
            );
            
        } catch (\Exception $e) {
            Log::error('Email analysis failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return $this->buildResponse('unclear', [], 'low', false, $emailContent);
        }
    }

    private function normalizeContent(string $content): string
    {
        // Remove HTML tags but preserve line breaks
        $content = strip_tags($content);
        
        // Remove email headers and quoted text
        $lines = explode("\n", $content);
        $cleanLines = [];
        
        foreach ($lines as $line) {
            $trimmed = trim($line);
            
            // Skip common email headers and signatures
            if (preg_match('/^(On\s.+wrote:|From:|Sent:|To:|Subject:|Date:)/i', $trimmed)) {
                continue;
            }
            
            // Skip quoted text
            if (preg_match('/^>+/', $trimmed)) {
                continue;
            }
            
            // Skip common signatures
            if (preg_match('/^(Best regards|Sincerely|Thanks|Thank you|Regards|Cheers),?$/i', $trimmed)) {
                break;
            }
            
            $cleanLines[] = $trimmed;
        }
        
        $content = implode(' ', $cleanLines);
        
        // Convert to lowercase
        $content = strtolower($content);
        
        // Remove extra whitespace
        $content = preg_replace('/\s+/', ' ', $content);
        
        // Remove email addresses and URLs
        $content = preg_replace('/\b[\w\.-]+@[\w\.-]+\.\w{2,}\b/', '', $content);
        $content = preg_replace('/https?:\/\/\S+/', '', $content);
        
        return trim($content);
    }

    private function isIrrelevant(string $content): bool
    {
        $irrelevantPatterns = [
            '/out of office|ooo/i',
            '/auto.?reply|auto.?response/i',
            '/vacation until|on leave|on holiday/i',
            '/unsubscribe|remove me|opt.?out/i',
            '/this is an automated message/i',
            '/do not reply|noreply/i',
            '/mailer.?daemon|delivery failed/i',
            '/delivery status notification/i',
            '/undeliverable|bounced/i',
            '/spam|junk/i',
            '/test.?message/i',
            '/weekly.?digest|newsletter/i',
            '/security alert|login attempt/i',
            '/invoice|payment|receipt/i',
            '/order confirmation/i',
            '/subscription renewal/i',
        ];
        
        foreach ($irrelevantPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        
        // Check if content is too short
        $wordCount = str_word_count($content);
        if ($wordCount < 3) {
            return true;
        }
        
        // Check for gibberish or non-English content
        $englishWordCount = preg_match_all('/\b(the|and|you|that|for|with|this|have|from|your)\b/i', $content);
        if ($wordCount > 10 && $englishWordCount / $wordCount < 0.1) {
            return true;
        }
        
        return false;
    }

    private function classifyIntent(string $content): string
    {
        // Price shared with clear numbers
        if (preg_match('/(?:is|are|costs?|price|rate|charges?|fee)\s*(?:is\s*)?(?:usd\s*)?\$?\s*\d+/i', $content) ||
            preg_match('/\$?\s*\d+\s*(?:usd|dollars?)?\s*(?:per|for|each|post|article|link)/i', $content)) {
            return 'price_shared';
        }
        
        // Specific service prices
        foreach ($this->serviceKeywords as $service => $keywords) {
            foreach ($keywords as $keyword) {
                if (preg_match("/{$keyword}.*?\$?\s*\d+/i", $content) ||
                    preg_match('/\$?\s*\d+.*?' . preg_quote($keyword, '/') . '/i', $content)) {
                    return 'price_shared';
                }
            }
        }
        
        // Ask for budget/offer
        $askPatterns = [
            '/what.*?(?:your|ur).*?budget/i',
            '/your.*?offer/i',
            '/please.*?(?:share|send).*?budget/i',
            '/what.*?price.*?offer/i',
            '/how much.*?(?:pay|budget)/i',
            '/what.*?rate.*?pay/i',
            '/let me know.*?budget/i',
            '/send me.*?budget/i',
            '/tell me.*?budget/i',
            '/budget.*?range/i',
            '/price.*?range/i',
        ];
        
        foreach ($askPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return 'asks_for_offer';
            }
        }
        
        // Negotiation patterns
        $negotiatePatterns = [
            '/can you do.*?\$?\d+/i',
            '/lowest.*?\$?\d+/i',
            '/counter.*?offer/i',
            '/negotiate|bargain/i',
            '/how about.*?\$?\d+/i',
            '/would you consider.*?\$?\d+/i',
            '/can we.*?\$?\d+/i',
            '/what about.*?\$?\d+/i',
            '/best price|final price/i',
            '/discount|cheaper|lower/i',
        ];
        
        foreach ($negotiatePatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return 'negotiate';
            }
        }
        
        // Acceptance patterns
        $acceptPatterns = [
            '/deal.*?confirmed|confirm.*?deal/i',
            '/sounds? good|great|perfect/i',
            '/i accept|we accept/i',
            '/agreed|agreement/i',
            '/let.*?do it|let\'s do it/i',
            '/proceed|go ahead/i',
            '/yes.*?go.*?ahead/i',
            '/approved|approval/i',
            '/send.*?payment|make payment/i',
            '/paypal|wise|stripe|bank.*?details/i',
            '/invoice me|send invoice/i',
            '/where.*?send.*?money/i',
        ];
        
        foreach ($acceptPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return 'accepted';
            }
        }
        
        // Rejection patterns
        $rejectPatterns = [
            '/not interested|not.*?interest/i',
            '/don\'t accept|do not accept/i',
            '/not accepting/i',
            '/we don\'t.*?guest post/i',
            '/not looking.*?right now/i',
            '/decline|refuse|reject/i',
            '/sorry.*?can\'t|sorry.*?cannot/i',
            '/currently.*?not.*?accepting/i',
            '/policy.*?not.*?allow/i',
            '/only.*?paid.*?collaboration/i',
            '/charge.*?money/i',
        ];
        
        foreach ($rejectPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return 'rejected';
            }
        }
        
        // Vague/partial responses
        $vaguePatterns = [
            '/depends on.*?content|quality/i',
            '/send.*?details|more.*?info/i',
            '/need.*?information/i',
            '/what.*?about|tell me more/i',
            '/could you.*?elaborate/i',
            '/sample.*?content|example/i',
            '/guidelines|requirements/i',
            '/topic.*?idea|content.*?idea/i',
            '/let me think|i\'ll think/i',
            '/get back.*?you/i',
            '/check.*?get back/i',
        ];
        
        foreach ($vaguePatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return 'unclear';
            }
        }
        
        return 'unclear';
    }

    private function extractServicesAndPrices(string $content, string $intent): array
    {
        $services = [
            'guest_posting' => 0,
            'link_insertion' => 0,
            'press_releases' => 0,
        ];
        
        if (!in_array($intent, ['price_shared', 'negotiate', 'accepted'])) {
            return $services;
        }
        
        // Extract all currency amounts with context
        preg_match_all('/(?:(?:usd|eur|gbp|inr|aud|cad|jpy|cny|rub|brl|rs|₹|€|£|¥|₽|R\$)\s*)?\$?\s*(\d+(?:[.,]\d+)?)(?:\s*(?:usd|eur|gbp|inr|aud|cad|jpy|cny|rub|brl|dollars?|euros?|pounds?|rupees?))?/i', $content, $matches);
        
        if (empty($matches[1])) {
            return $services;
        }
        
        // Convert prices to float
        $prices = array_map(function($price) {
            return floatval(str_replace(',', '', $price));
        }, $matches[1]);
        
        // Get context around each price
        foreach ($prices as $index => $price) {
            $pricePosition = strpos($content, (string)$matches[0][$index]);
            $context = substr($content, max(0, $pricePosition - 50), 100);
            
            // Determine service for this price
            $service = $this->determineServiceFromContext($context, $content);
            
            // Assign price to service (lowest price per service)
            if ($service && ($services[$service] === 0 || $price < $services[$service])) {
                $services[$service] = $price;
            }
        }
        
        // If no service detected but we have prices, default to guest_posting
        if (array_sum($services) === 0 && !empty($prices)) {
            $services['guest_posting'] = min($prices);
        }
        
        // Convert to USD
        $services = $this->convertPricesToUSD($services, $content);
        
        return $services;
    }

    private function determineServiceFromContext(string $context, string $fullContent): ?string
    {
        $context = strtolower($context);
        
        foreach ($this->serviceKeywords as $service => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($context, $keyword) || str_contains($fullContent, $keyword)) {
                    return $service;
                }
            }
        }
        
        // Additional patterns
        if (preg_match('/post|article|content|blog/i', $context)) {
            return 'guest_posting';
        }
        
        if (preg_match('/link|backlink|dofollow|nofollow/i', $context)) {
            return 'link_insertion';
        }
        
        if (preg_match('/press|pr|media|news/i', $context)) {
            return 'press_releases';
        }
        
        return null;
    }

    private function convertPricesToUSD(array $services, string $content): array
    {
        // Detect currency
        $currency = $this->detectCurrency($content);
        
        $rate = $this->currencyRates[strtoupper($currency)] ?? 1;
        
        foreach ($services as $service => $price) {
            if ($price > 0) {
                $services[$service] = round($price * $rate, 2);
            }
        }
        
        return $services;
    }

    private function detectCurrency(string $content): string
    {
        $currencySymbols = [
            '€' => 'EUR',
            '£' => 'GBP',
            '₹' => 'INR',
            '¥' => 'JPY',
            '₽' => 'RUB',
            'R$' => 'BRL',
        ];
        
        foreach ($currencySymbols as $symbol => $currency) {
            if (str_contains($content, $symbol)) {
                return $currency;
            }
        }
        
        $currencyWords = [
            'usd' => 'USD',
            'dollar' => 'USD',
            'eur' => 'EUR',
            'euro' => 'EUR',
            'gbp' => 'GBP',
            'pound' => 'GBP',
            'inr' => 'INR',
            'rupee' => 'INR',
            'aud' => 'AUD',
            'cad' => 'CAD',
            'jpy' => 'JPY',
            'yen' => 'JPY',
            'cny' => 'CNY',
            'yuan' => 'CNY',
            'rub' => 'RUB',
            'ruble' => 'RUB',
            'brl' => 'BRL',
            'real' => 'BRL',
        ];
        
        foreach ($currencyWords as $word => $currency) {
            if (preg_match("/\b{$word}\b/i", $content)) {
                return $currency;
            }
        }
        
        return 'USD'; // Default
    }

    private function isAccepted(string $content, string $intent): bool
    {
        if ($intent === 'accepted') {
            return true;
        }
        
        $acceptanceIndicators = [
            '/yes.*?proceed/i',
            '/ready.*?start/i',
            '/where.*?send.*?payment/i',
            '/payment.*?details/i',
            '/bank.*?information/i',
            '/paypal.*?email/i',
            '/wise.*?transfer/i',
            '/stripe.*?link/i',
            '/send.*?invoice/i',
            '/make.*?payment/i',
        ];
        
        foreach ($acceptanceIndicators as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        
        return false;
    }

    private function isNegotiation(string $content, string $intent): bool
    {
        if ($intent === 'negotiate') {
            return true;
        }
        
        $negotiationWords = ['counter', 'offer', 'price', 'deal', 'discount', 'lower', 'cheaper'];
        $wordCount = str_word_count($content);
        $negotiationCount = 0;
        
        foreach ($negotiationWords as $word) {
            if (stripos($content, $word) !== false) {
                $negotiationCount++;
            }
        }
        
        return $negotiationCount >= 2 || ($wordCount > 20 && $negotiationCount >= 1);
    }

    private function extractAdditionalData(string $content): array
    {
        $data = [
            'content_quality' => null,
            'response_time_request' => null,
            'additional_requirements' => [],
            'contact_preference' => null,
            'next_steps' => [],
        ];
        
        // Check for content quality mentions
        if (preg_match('/(high|good|great|excellent).*?(quality|content)/i', $content)) {
            $data['content_quality'] = 'high';
        } elseif (preg_match('/(low|poor|bad).*?(quality|content)/i', $content)) {
            $data['content_quality'] = 'low';
        }
        
        // Check for response time requests
        if (preg_match('/(urgent|asap|soon|quick).*?(response|reply)/i', $content)) {
            $data['response_time_request'] = 'urgent';
        } elseif (preg_match('/(within|in).*?(\d+).*?(hours|days)/i', $content, $matches)) {
            $data['response_time_request'] = "within_{$matches[2]}_{$matches[3]}";
        }
        
        // Check for additional requirements
        $requirements = [
            'topic_approval' => '/topic.*?approv|approv.*?topic/i',
            'editorial_rights' => '/editorial.*?right|edit.*?control/i',
            'dofollow_link' => '/dofollow|follow.*?link/i',
            'nofollow_link' => '/nofollow/i',
            'permanent_link' => '/permanent|permanently/i',
            'content_exclusivity' => '/exclusive|unique.*?content/i',
        ];
        
        foreach ($requirements as $key => $pattern) {
            if (preg_match($pattern, $content)) {
                $data['additional_requirements'][] = $key;
            }
        }
        
        // Contact preference
        if (preg_match('/(email|call|phone|skype|zoom|meet)/i', $content, $matches)) {
            $data['contact_preference'] = strtolower($matches[1]);
        }
        
        // Next steps
        if (preg_match('/send.*?(content|article|topic)/i', $content)) {
            $data['next_steps'][] = 'send_content';
        }
        if (preg_match('/waiting.*?(payment|invoice)/i', $content)) {
            $data['next_steps'][] = 'await_payment';
        }
        if (preg_match('/contact.*?(again|later)/i', $content)) {
            $data['next_steps'][] = 'follow_up';
        }
        
        return $data;
    }

    private function calculateConfidence(string $content, string $intent, array $services): string
    {
        // High confidence conditions
        if ($intent === 'accepted' || $intent === 'rejected') {
            return 'high';
        }
        
        if ($intent === 'price_shared') {
            $hasPrice = array_sum($services) > 0;
            $hasServiceContext = false;
            
            foreach ($this->serviceKeywords as $keywords) {
                foreach ($keywords as $keyword) {
                    if (stripos($content, $keyword) !== false) {
                        $hasServiceContext = true;
                        break 2;
                    }
                }
            }
            
            if ($hasPrice && $hasServiceContext) {
                return 'high';
            }
            
            if ($hasPrice && strlen($content) > 50) {
                return 'medium';
            }
        }
        
        // Medium confidence conditions
        if ($intent === 'negotiate' || $intent === 'asks_for_offer') {
            $wordCount = str_word_count($content);
            if ($wordCount > 30) {
                return 'medium';
            }
        }
        
        if ($intent === 'unclear' && strlen($content) > 100) {
            return 'medium';
        }
        
        // Low confidence for everything else
        return 'low';
    }

    private function buildResponse(
        string $intent, 
        array $services, 
        string $confidence, 
        bool $accepted, 
        string $originalContent,
        bool $isNegotiated = false,
        array $extractedData = []
    ): array {
        // Filter out zero prices
        $filteredServices = array_filter($services, function($price) {
            return $price > 0;
        });
        
        // Ensure all required services exist
        $finalServices = [
            'guest_posting' => $services['guest_posting'] ?? 0,
            'link_insertion' => $services['link_insertion'] ?? 0,
            'press_releases' => $services['press_releases'] ?? 0,
        ];
        
        // Detect if this is a negotiation counter
        $isCounterOffer = $isNegotiated && $intent === 'price_shared';
        
        return [
            'intent' => $intent,
            'accepted' => $accepted,
            'services' => $finalServices,
            'other_services' => $filteredServices,
            'confidence' => $confidence,
            'is_negotiated' => $isNegotiated,
            'is_counter_offer' => $isCounterOffer,
            'extracted_data' => $extractedData,
            'content_hash' => md5($originalContent),
            'analysis_timestamp' => now()->toIso8601String(),
            'version' => '2.0',
        ];
    }
    
    public function validatePriceQuote(PriceQuote $quote): array
    {
        $validation = [
            'is_valid' => true,
            'issues' => [],
            'suggestions' => [],
        ];
        
        // Check price合理性
        $maxReasonablePrice = 1000; // USD
        foreach ($quote->services as $service => $price) {
            if ($price > $maxReasonablePrice) {
                $validation['is_valid'] = false;
                $validation['issues'][] = "{$service}_price_too_high";
                $validation['suggestions'][] = "Consider verifying this price, seems unusually high for {$service}";
            }
            
            if ($price > 0 && $price < 10) {
                $validation['issues'][] = "{$service}_price_suspiciously_low";
                $validation['suggestions'][] = "Price seems very low for {$service}, might be for different service or currency";
            }
        }
        
        // Check confidence vs intent
        if ($quote->confidence === 'high' && $quote->intent === 'unclear') {
            $validation['issues'][] = 'confidence_intent_mismatch';
            $validation['suggestions'][] = 'High confidence with unclear intent might indicate misclassification';
        }
        
        // Check for multiple services at same price
        $nonZeroPrices = array_filter($quote->services);
        if (count($nonZeroPrices) > 1) {
            $uniquePrices = array_unique($nonZeroPrices);
            if (count($uniquePrices) === 1) {
                $validation['issues'][] = 'identical_prices_multiple_services';
                $validation['suggestions'][] = 'All services have same price, might be generic rate or misunderstanding';
            }
        }
        
        return $validation;
    }
}