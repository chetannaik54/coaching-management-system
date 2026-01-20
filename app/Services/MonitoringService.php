<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class MonitoringService
{
    /**
     * Check system health
     */
    public function checkSystemHealth(): array
    {
        $health = [
            'status' => 'healthy',
            'timestamp' => now(),
            'checks' => []
        ];

        // Database connectivity
        $health['checks']['database'] = $this->checkDatabase();
        
        // Cache connectivity
        $health['checks']['cache'] = $this->checkCache();
        
        // Storage accessibility
        $health['checks']['storage'] = $this->checkStorage();
        
        // Memory usage
        $health['checks']['memory'] = $this->checkMemoryUsage();
        
        // Disk space
        $health['checks']['disk_space'] = $this->checkDiskSpace();
        
        // Queue status
        $health['checks']['queue'] = $this->checkQueue();
        
        // Determine overall status
        $failedChecks = collect($health['checks'])->filter(function($check) {
            return $check['status'] !== 'ok';
        });
        
        if ($failedChecks->count() > 0) {
            $health['status'] = $failedChecks->contains(function($check) {
                return $check['status'] === 'critical';
            }) ? 'critical' : 'warning';
        }
        
        return $health;
    }

    /**
     * Check database connectivity
     */
    protected function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();
            $queryTime = microtime(true);
            DB::select('SELECT 1');
            $queryTime = (microtime(true) - $queryTime) * 1000;
            
            return [
                'status' => 'ok',
                'message' => 'Database connection successful',
                'response_time' => round($queryTime, 2) . 'ms'
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'critical',
                'message' => 'Database connection failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check cache connectivity
     */
    protected function checkCache(): array
    {
        try {
            $testKey = 'health_check_' . time();
            $testValue = 'test_value';
            
            Cache::put($testKey, $testValue, 60);
            $retrieved = Cache::get($testKey);
            Cache::forget($testKey);
            
            if ($retrieved === $testValue) {
                return [
                    'status' => 'ok',
                    'message' => 'Cache is working properly',
                    'driver' => config('cache.default')
                ];
            } else {
                return [
                    'status' => 'warning',
                    'message' => 'Cache read/write test failed',
                    'driver' => config('cache.default')
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'warning',
                'message' => 'Cache test failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check storage accessibility
     */
    protected function checkStorage(): array
    {
        try {
            $testFile = 'health_check_' . time() . '.txt';
            $testContent = 'Health check test file';
            
            Storage::put($testFile, $testContent);
            $retrieved = Storage::get($testFile);
            Storage::delete($testFile);
            
            if ($retrieved === $testContent) {
                return [
                    'status' => 'ok',
                    'message' => 'Storage is accessible',
                    'driver' => config('filesystems.default')
                ];
            } else {
                return [
                    'status' => 'warning',
                    'message' => 'Storage read/write test failed'
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'warning',
                'message' => 'Storage test failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check memory usage
     */
    protected function checkMemoryUsage(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        $usagePercentage = ($memoryUsage / $memoryLimit) * 100;
        
        $status = 'ok';
        if ($usagePercentage > 90) {
            $status = 'critical';
        } elseif ($usagePercentage > 75) {
            $status = 'warning';
        }
        
        return [
            'status' => $status,
            'message' => 'Memory usage: ' . round($usagePercentage, 1) . '%',
            'current_usage' => $this->formatBytes($memoryUsage),
            'memory_limit' => $this->formatBytes($memoryLimit),
            'percentage' => round($usagePercentage, 1)
        ];
    }

    /**
     * Check disk space
     */
    protected function checkDiskSpace(): array
    {
        try {
            $path = storage_path();
            $freeBytes = disk_free_space($path);
            $totalBytes = disk_total_space($path);
            $usedBytes = $totalBytes - $freeBytes;
            $usagePercentage = ($usedBytes / $totalBytes) * 100;
            
            $status = 'ok';
            if ($usagePercentage > 95) {
                $status = 'critical';
            } elseif ($usagePercentage > 85) {
                $status = 'warning';
            }
            
            return [
                'status' => $status,
                'message' => 'Disk usage: ' . round($usagePercentage, 1) . '%',
                'free_space' => $this->formatBytes($freeBytes),
                'total_space' => $this->formatBytes($totalBytes),
                'percentage' => round($usagePercentage, 1)
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'warning',
                'message' => 'Unable to check disk space',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Check queue status
     */
    protected function checkQueue(): array
    {
        try {
            // This is a basic check - in production you'd want more sophisticated monitoring
            $queueDriver = config('queue.default');
            
            return [
                'status' => 'ok',
                'message' => 'Queue driver configured',
                'driver' => $queueDriver,
                'note' => 'Monitor queue workers separately'
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'warning',
                'message' => 'Queue check failed',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Log performance metrics
     */
    public function logPerformanceMetrics(): void
    {
        $metrics = [
            'timestamp' => now(),
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'execution_time' => microtime(true) - (defined('LARAVEL_START') ? LARAVEL_START : microtime(true)),
            'included_files' => count(get_included_files()),
        ];

        // Add database metrics if available
        if (DB::getQueryLog()) {
            $metrics['database_queries'] = count(DB::getQueryLog());
            $metrics['query_time'] = collect(DB::getQueryLog())->sum('time');
        }

        Log::channel('performance')->info('Performance metrics', $metrics);
    }

    /**
     * Monitor application errors
     */
    public function monitorErrors(): array
    {
        $errorStats = Cache::remember('error_stats', 300, function() {
            // In production, you'd read from error logs or error tracking service
            $logPath = storage_path('logs/laravel.log');
            
            if (!file_exists($logPath)) {
                return ['errors' => 0, 'warnings' => 0, 'last_check' => now()];
            }
            
            $logContent = file_get_contents($logPath);
            $lines = explode("\n", $logContent);
            
            $errors = 0;
            $warnings = 0;
            $today = now()->format('Y-m-d');
            
            foreach ($lines as $line) {
                if (strpos($line, $today) !== false) {
                    if (strpos($line, '.ERROR:') !== false) {
                        $errors++;
                    } elseif (strpos($line, '.WARNING:') !== false) {
                        $warnings++;
                    }
                }
            }
            
            return [
                'errors' => $errors,
                'warnings' => $warnings,
                'last_check' => now()
            ];
        });
        
        return $errorStats;
    }

    /**
     * Get security metrics
     */
    public function getSecurityMetrics(): array
    {
        return [
            'failed_logins_24h' => $this->getFailedLoginsCount(),
            'blocked_ips' => $this->getBlockedIpsCount(),
            'suspicious_activities' => $this->getSuspiciousActivitiesCount(),
            'last_security_scan' => Cache::get('last_security_scan', 'Never'),
        ];
    }

    /**
     * Get failed logins count
     */
    protected function getFailedLoginsCount(): int
    {
        // This would integrate with your security logging
        return Cache::get('failed_logins_24h', 0);
    }

    /**
     * Get blocked IPs count
     */
    protected function getBlockedIpsCount(): int
    {
        // Count currently blocked IPs
        if (config('cache.default') === 'redis') {
            try {
                $redis = \Illuminate\Support\Facades\Redis::connection();
                $keys = $redis->keys('ip_locked:*');
                return count($keys);
            } catch (\Exception $e) {
                return 0;
            }
        }
        return 0;
    }

    /**
     * Get suspicious activities count
     */
    protected function getSuspiciousActivitiesCount(): int
    {
        return Cache::get('suspicious_activities_24h', 0);
    }

    /**
     * Generate system report
     */
    public function generateSystemReport(): array
    {
        return [
            'generated_at' => now(),
            'system_health' => $this->checkSystemHealth(),
            'performance_metrics' => app(PerformanceService::class)->getPerformanceMetrics(),
            'database_metrics' => app(PerformanceService::class)->getDatabaseMetrics(),
            'error_statistics' => $this->monitorErrors(),
            'security_metrics' => $this->getSecurityMetrics(),
            'uptime' => $this->getUptime(),
        ];
    }

    /**
     * Get system uptime
     */
    protected function getUptime(): array
    {
        $uptimeFile = storage_path('app/uptime.txt');
        
        if (!file_exists($uptimeFile)) {
            file_put_contents($uptimeFile, now()->timestamp);
        }
        
        $startTime = Carbon::createFromTimestamp(file_get_contents($uptimeFile));
        $uptime = $startTime->diffForHumans(now(), true);
        
        return [
            'started_at' => $startTime,
            'duration' => $uptime,
            'days' => $startTime->diffInDays(now())
        ];
    }

    /**
     * Parse memory limit string to bytes
     */
    protected function parseMemoryLimit(string $limit): int
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $value = (int) $limit;
        
        switch ($last) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }
        
        return $value;
    }

    /**
     * Format bytes to human readable format
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * Send alert if system health is critical
     */
    public function checkAndAlert(): void
    {
        $health = $this->checkSystemHealth();
        
        if ($health['status'] === 'critical') {
            $this->sendCriticalAlert($health);
        }
    }

    /**
     * Send critical system alert
     */
    protected function sendCriticalAlert(array $health): void
    {
        Log::critical('System health critical', $health);
        
        // In production, you'd send email/SMS alerts here
        // app(NotificationService::class)->sendSystemAlert($health);
    }
}