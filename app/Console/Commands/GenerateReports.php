<?php

// app/Console/Commands/GenerateReports.php
namespace App\Console\Commands;

use App\Models\Campaign;
use App\Models\PriceQuote;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class GenerateReports extends Command
{
    protected $signature = 'reports:generate {--type=daily} {--date=}';
    protected $description = 'Generate system reports';

    public function handle()
    {
        $type = $this->option('type');
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : now();
        
        switch ($type) {
            case 'daily':
                $this->generateDailyReport($date);
                break;
            case 'weekly':
                $this->generateWeeklyReport($date);
                break;
            case 'monthly':
                $this->generateMonthlyReport($date);
                break;
            default:
                $this->error("Unknown report type: {$type}");
                return 1;
        }
        
        $this->info("{$type} report generated successfully");
        return 0;
    }
    
    private function generateDailyReport(Carbon $date)
    {
        $startDate = $date->copy()->startOfDay();
        $endDate = $date->copy()->endOfDay();
        
        $data = [
            'period' => 'daily',
            'date' => $date->toDateString(),
            'campaigns' => Campaign::whereBetween('created_at', [$startDate, $endDate])->count(),
            'emails_sent' => \App\Models\SentEmail::whereBetween('created_at', [$startDate, $endDate])->count(),
            'replies_received' => \App\Models\SentEmail::whereBetween('replied_at', [$startDate, $endDate])->count(),
            'prices_collected' => PriceQuote::whereBetween('created_at', [$startDate, $endDate])->count(),
            'average_price' => PriceQuote::whereBetween('created_at', [$startDate, $endDate])->avg('guest_posting_price'),
            'reply_rate' => $this->calculateReplyRate($startDate, $endDate),
        ];
        
        $filename = "reports/daily_{$date->format('Y-m-d')}.json";
        Storage::disk('local')->put($filename, json_encode($data, JSON_PRETTY_PRINT));
    }
    
    private function calculateReplyRate(Carbon $start, Carbon $end): float
    {
        $sent = \App\Models\SentEmail::whereBetween('created_at', [$start, $end])->count();
        $replied = \App\Models\SentEmail::whereBetween('replied_at', [$start, $end])->count();
        
        if ($sent === 0) return 0;
        
        return round(($replied / $sent) * 100, 2);
    }
    
    private function generateWeeklyReport(Carbon $date)
    {
        // Similar implementation for weekly
    }
    
    private function generateMonthlyReport(Carbon $date)
    {
        // Similar implementation for monthly
    }
}