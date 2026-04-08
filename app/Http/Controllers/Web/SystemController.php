<?php
// app/Http\Controllers\Web\SystemController.php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;

class SystemController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin');
    }
    
    public function health()
    {
        $health = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'queue' => $this->checkQueue(),
            'storage' => $this->checkStorage(),
            'environment' => $this->checkEnvironment(),
        ];
        
        $overall = !in_array(false, array_column($health, 'status'));
        
        return view('system.health', compact('health', 'overall'));
    }
    
    public function queue()
    {
        $queueStats = [
            'pending' => DB::table('jobs')->count(),
            'failed' => DB::table('failed_jobs')->count(),
            'processed_today' => DB::table('jobs')
                ->whereDate('created_at', today())
                ->count(),
            'failed_today' => DB::table('failed_jobs')
                ->whereDate('failed_at', today())
                ->count(),
        ];
        
        $recentJobs = DB::table('jobs')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
        
        $recentFailures = DB::table('failed_jobs')
            ->orderBy('failed_at', 'desc')
            ->limit(20)
            ->get();
        
        return view('system.queue', compact('queueStats', 'recentJobs', 'recentFailures'));
    }
    
    public function logs()
    {
        $logFile = storage_path('logs/laravel.log');
        
        if (!file_exists($logFile)) {
            $logs = ['No log file found.'];
        } else {
            $logs = array_slice(file($logFile, FILE_IGNORE_NEW_LINES), -100);
            $logs = array_reverse($logs);
        }
        
        $errorLogs = array_filter($logs, function($log) {
            return str_contains($log, '.ERROR') || 
                   str_contains($log, '.CRITICAL') || 
                   str_contains($log, '.ALERT') || 
                   str_contains($log, '.EMERGENCY');
        });
        
        return view('system.logs', compact('logs', 'errorLogs'));
    }
    
    public function backup()
    {
        $backups = [];
        
        if (file_exists(storage_path('app/backups'))) {
            $files = scandir(storage_path('app/backups'));
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..') {
                    $backups[] = [
                        'name' => $file,
                        'size' => filesize(storage_path("app/backups/{$file}")),
                        'modified' => filemtime(storage_path("app/backups/{$file}")),
                    ];
                }
            }
        }
        
        usort($backups, function($a, $b) {
            return $b['modified'] <=> $a['modified'];
        });
        
        return view('system.backup', compact('backups'));
    }
    
    public function createBackup()
    {
        try {
            Artisan::call('backup:run', ['--only-db' => true]);
            
            return back()->with('success', 'Backup created successfully!');
            
        } catch (\Exception $e) {
            return back()->with('error', 'Backup failed: ' . $e->getMessage());
        }
    }
    
    public function clearCache()
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');
            
            return back()->with('success', 'Cache cleared successfully!');
            
        } catch (\Exception $e) {
            return back()->with('error', 'Cache clear failed: ' . $e->getMessage());
        }
    }
    
    private function checkDatabase()
    {
        try {
            DB::connection()->getPdo();
            return [
                'status' => true,
                'message' => 'Connected successfully',
                'details' => [
                    'Driver' => DB::connection()->getDriverName(),
                    'Database' => DB::connection()->getDatabaseName(),
                ]
            ];
        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Connection failed: ' . $e->getMessage(),
                'details' => []
            ];
        }
    }
    
    private function checkCache()
    {
        try {
            Cache::put('health_check', 'ok', 10);
            $value = Cache::get('health_check');
            
            return [
                'status' => $value === 'ok',
                'message' => $value === 'ok' ? 'Working correctly' : 'Cache retrieval failed',
                'details' => [
                    'Driver' => config('cache.default'),
                ]
            ];
        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Cache failed: ' . $e->getMessage(),
                'details' => []
            ];
        }
    }
    
    private function checkQueue()
    {
        try {
            $pending = DB::table('jobs')->count();
            $failed = DB::table('failed_jobs')->count();
            
            return [
                'status' => true,
                'message' => 'Queue system is running',
                'details' => [
                    'Pending Jobs' => $pending,
                    'Failed Jobs' => $failed,
                    'Connection' => config('queue.default'),
                ]
            ];
        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Queue check failed: ' . $e->getMessage(),
                'details' => []
            ];
        }
    }
    
    private function checkStorage()
    {
        try {
            $storagePath = storage_path();
            $free = disk_free_space($storagePath);
            $total = disk_total_space($storagePath);
            $used = $total - $free;
            
            return [
                'status' => ($free / $total) > 0.1, // At least 10% free
                'message' => ($free / $total) > 0.1 ? 'Sufficient storage available' : 'Low disk space',
                'details' => [
                    'Total' => $this->formatBytes($total),
                    'Used' => $this->formatBytes($used),
                    'Free' => $this->formatBytes($free),
                    'Free Percentage' => round(($free / $total) * 100, 2) . '%',
                ]
            ];
        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Storage check failed: ' . $e->getMessage(),
                'details' => []
            ];
        }
    }
    
    private function checkEnvironment()
    {
        $checks = [
            'APP_DEBUG' => env('APP_DEBUG') === false,
            'APP_ENV' => env('APP_ENV') === 'production',
            'APP_KEY' => !empty(env('APP_KEY')),
            'QUEUE_CONNECTION' => env('QUEUE_CONNECTION') === 'database' || env('QUEUE_CONNECTION') === 'redis',
        ];
        
        $failed = array_filter($checks, fn($status) => !$status);
        
        return [
            'status' => empty($failed),
            'message' => empty($failed) ? 'Environment configured correctly' : 'Environment issues detected',
            'details' => $checks
        ];
    }
    
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}