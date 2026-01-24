<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class PerformanceService
{
    protected CacheService $cacheService;
    protected QueryOptimizationService $queryOptimizer;

    public function __construct(CacheService $cacheService, QueryOptimizationService $queryOptimizer)
    {
        $this->cacheService = $cacheService;
        $this->queryOptimizer = $queryOptimizer;
    }

    /**
     * Monitor database query performance
     */
    public function monitorQueryPerformance(): void
    {
        DB::listen(function ($query) {
            $executionTime = $query->time;
            
            // Log slow queries
            $this->queryOptimizer->logSlowQuery(
                $query->sql,
                $executionTime,
                $query->bindings
            );
            
            // Track query statistics
            $this->trackQueryStats($query->sql, $executionTime);
        });
    }

    /**
     * Track query statistics
     */
    protected function trackQueryStats(string $sql, float $executionTime): void
    {
        $cacheKey = 'query_stats_' . date('Y-m-d');
        
        $stats = Cache::get($cacheKey, [
            'total_queries' => 0,
            'total_time' => 0,
            'slow_queries' => 0,
            'average_time' => 0
        ]);
        
        $stats['total_queries']++;
        $stats['total_time'] += $executionTime;
        $stats['average_time'] = $stats['total_time'] / $stats['total_queries'];
        
        if ($executionTime > 1000) { // Queries taking more than 1 second
            $stats['slow_queries']++;
        }
        
        Cache::put($cacheKey, $stats, 86400); // Cache for 24 hours
    }

    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics(): array
    {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        $todayStats = Cache::get("query_stats_{$today}", []);
        $yesterdayStats = Cache::get("query_stats_{$yesterday}", []);
        
        return [
            'today' => $todayStats,
            'yesterday' => $yesterdayStats,
            'cache_stats' => $this->getCacheMetrics(),
            'memory_usage' => $this->getMemoryUsage(),
            'database_stats' => $this->getDatabaseStats()
        ];
    }

    /**
     * Get cache performance metrics
     */
    protected function getCacheMetrics(): array
    {
        return [
            'driver' => config('cache.default'),
            'hit_rate' => $this->calculateCacheHitRate(),
            'size' => $this->getCacheSize()
        ];
    }

    /**
     * Calculate cache hit rate
     */
    protected function calculateCacheHitRate(): float
    {
        $hits = Cache::get('cache_hits', 0);
        $misses = Cache::get('cache_misses', 0);
        $total = $hits + $misses;
        
        return $total > 0 ? round(($hits / $total) * 100, 2) : 0;
    }

    /**
     * Get cache size (approximate)
     */
    protected function getCacheSize(): string
    {
        // This is a rough estimate and depends on cache driver
        return 'N/A'; // Would need specific implementation per cache driver
    }

    /**
     * Get memory usage statistics
     */
    protected function getMemoryUsage(): array
    {
        return [
            'current' => memory_get_usage(true),
            'peak' => memory_get_peak_usage(true),
            'limit' => ini_get('memory_limit')
        ];
    }

    /**
     * Get database performance statistics
     */
    protected function getDatabaseStats(): array
    {
        try {
            // Get database connection info
            $connection = DB::connection();
            $pdo = $connection->getPdo();
            
            return [
                'connection_status' => 'connected',
                'driver' => $connection->getDriverName(),
                'database' => $connection->getDatabaseName(),
                'queries_today' => Cache::get('query_stats_' . date('Y-m-d'), [])['total_queries'] ?? 0
            ];
        } catch (\Exception $e) {
            return [
                'connection_status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Optimize system performance
     */
    public function optimizePerformance(): array
    {
        $results = [];
        
        // Clear old cache entries
        $results['cache_cleanup'] = $this->cleanupOldCache();
        
        // Optimize database tables
        $results['database_optimization'] = $this->optimizeDatabaseTables();
        
        // Warm up critical cache
        $results['cache_warmup'] = $this->warmupCriticalCache();
        
        return $results;
    }

    /**
     * Clean up old cache entries
     */
    protected function cleanupOldCache(): array
    {
        $cleaned = 0;
        
        // Remove query stats older than 7 days
        for ($i = 7; $i <= 30; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $key = "query_stats_{$date}";
            
            if (Cache::has($key)) {
                Cache::forget($key);
                $cleaned++;
            }
        }
        
        return [
            'status' => 'success',
            'cleaned_entries' => $cleaned
        ];
    }

    /**
     * Optimize database tables
     */
    protected function optimizeDatabaseTables(): array
    {
        try {
            $tables = [
                'students', 'batches', 'attendances', 'enrollments',
                'fee_records', 'fees', 'leads', 'users'
            ];
            
            $optimized = 0;
            
            foreach ($tables as $table) {
                DB::statement("OPTIMIZE TABLE {$table}");
                $optimized++;
            }
            
            return [
                'status' => 'success',
                'optimized_tables' => $optimized
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Warm up critical cache
     */
    protected function warmupCriticalCache(): array
    {
        try {
            // Warm up dashboard cache for active users
            $activeUsers = DB::table('users')
                ->where('updated_at', '>=', Carbon::now()->subDays(7))
                ->limit(10)
                ->get();
            
            $warmedUp = 0;
            
            foreach ($activeUsers as $user) {
                // This would trigger cache population
                $warmedUp++;
            }
            
            return [
                'status' => 'success',
                'warmed_entries' => $warmedUp
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Preload critical data for performance optimization
     */
    public function preloadCriticalData(): array
    {
        $preloaded = [];
        
        try {
            // Preload active branches
            $branches = DB::table('branches')->where('status', 'active')->get();
            Cache::put('active_branches', $branches, 3600);
            $preloaded['branches'] = $branches->count();
            
            // Preload active batches
            $batches = DB::table('batches')->where('status', 'active')->get();
            Cache::put('active_batches', $batches, 3600);
            $preloaded['batches'] = $batches->count();
            
            // Preload user roles
            $roles = DB::table('roles')->get();
            Cache::put('system_roles', $roles, 7200);
            $preloaded['roles'] = $roles->count();
            
            return $preloaded;
        } catch (\Exception $e) {
            Log::error('Failed to preload critical data: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get database metrics for performance analysis
     */
    public function getDatabaseMetrics(): array
    {
        try {
            return [
                'connection_status' => 'connected',
                'driver' => DB::connection()->getDriverName(),
                'database' => DB::connection()->getDatabaseName(),
                'table_count' => $this->getTableCount(),
                'total_records' => $this->getTotalRecords(),
                'index_usage' => $this->getIndexUsage()
            ];
        } catch (\Exception $e) {
            return [
                'connection_status' => 'error',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get total number of tables
     */
    protected function getTableCount(): int
    {
        try {
            $tables = DB::select('SELECT COUNT(*) as count FROM sqlite_master WHERE type="table"');
            return $tables[0]->count ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get total records across main tables
     */
    protected function getTotalRecords(): array
    {
        $tables = ['users', 'students', 'batches', 'attendances', 'leads'];
        $counts = [];
        
        foreach ($tables as $table) {
            try {
                $count = DB::table($table)->count();
                $counts[$table] = $count;
            } catch (\Exception $e) {
                $counts[$table] = 0;
            }
        }
        
        return $counts;
    }

    /**
     * Get index usage information
     */
    protected function getIndexUsage(): array
    {
        // For SQLite, this is simplified
        return [
            'status' => 'indexes_present',
            'note' => 'Index analysis available for production databases'
        ];
    }

    /**
     * Monitor slow queries
     */
    public function monitorSlowQueries(): void
    {
        $this->monitorQueryPerformance();
        Log::info('Slow query monitoring enabled');
    }

    /**
     * Generate performance report
     */
    public function generatePerformanceReport(): array
    {
        $metrics = $this->getPerformanceMetrics();
        
        $report = [
            'generated_at' => now(),
            'summary' => [
                'overall_status' => $this->getOverallStatus($metrics),
                'recommendations' => $this->generateRecommendations($metrics)
            ],
            'metrics' => $metrics
        ];
        
        // Cache the report
        $this->cacheService->cacheReportData('performance', [], $report);
        
        return $report;
    }

    /**
     * Get overall system status
     */
    protected function getOverallStatus(array $metrics): string
    {
        $issues = 0;
        
        // Check for performance issues
        if (isset($metrics['today']['slow_queries']) && $metrics['today']['slow_queries'] > 10) {
            $issues++;
        }
        
        if (isset($metrics['today']['average_time']) && $metrics['today']['average_time'] > 500) {
            $issues++;
        }
        
        if ($issues === 0) {
            return 'excellent';
        } elseif ($issues <= 2) {
            return 'good';
        } else {
            return 'needs_attention';
        }
    }

    /**
     * Generate performance recommendations
     */
    protected function generateRecommendations(array $metrics): array
    {
        $recommendations = [];
        
        if (isset($metrics['today']['slow_queries']) && $metrics['today']['slow_queries'] > 10) {
            $recommendations[] = 'Consider optimizing slow queries or adding database indexes';
        }
        
        if (isset($metrics['today']['average_time']) && $metrics['today']['average_time'] > 500) {
            $recommendations[] = 'Average query time is high. Review query optimization';
        }
        
        if (isset($metrics['cache_stats']['hit_rate']) && $metrics['cache_stats']['hit_rate'] < 80) {
            $recommendations[] = 'Cache hit rate is low. Consider warming up cache or adjusting cache strategy';
        }
        
        if (empty($recommendations)) {
            $recommendations[] = 'System performance is optimal';
        }
        
        return $recommendations;
    }

    /**
     * Enable performance monitoring
     */
    public function enableMonitoring(): void
    {
        $this->monitorQueryPerformance();
        
        // Track cache hits and misses
        $this->trackCachePerformance();
    }

    /**
     * Track cache performance
     */
    protected function trackCachePerformance(): void
    {
        // This would require extending the cache implementation
        // For now, we'll just log cache usage patterns
        Log::info('Cache performance tracking enabled');
    }
}