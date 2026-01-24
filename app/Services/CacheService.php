<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CacheService
{
    // Cache durations in seconds
    const DASHBOARD_CACHE_DURATION = 300; // 5 minutes
    const ATTENDANCE_CACHE_DURATION = 600; // 10 minutes
    const STUDENT_CACHE_DURATION = 900; // 15 minutes
    const BATCH_CACHE_DURATION = 1800; // 30 minutes
    const REPORT_CACHE_DURATION = 3600; // 1 hour

    /**
     * Generate cache key with user context
     */
    public function generateCacheKey(string $prefix, array $params = []): string
    {
        $user = Auth::user();
        $baseKey = $prefix;
        
        if ($user) {
            $baseKey .= '_user_' . $user->id;
            
            // Add branch context for non-owners
            if (!$user->hasRole('owner') && $user->branch_id) {
                $baseKey .= '_branch_' . $user->branch_id;
            }
        }
        
        if (!empty($params)) {
            $baseKey .= '_' . md5(serialize($params));
        }
        
        return $baseKey;
    }

    /**
     * Cache dashboard data with role-based keys
     */
    public function cacheDashboardData(string $role, array $data, ?int $userId = null): void
    {
        $key = $this->generateCacheKey("dashboard_{$role}", ['user_id' => $userId]);
        Cache::put($key, $data, self::DASHBOARD_CACHE_DURATION);
    }

    /**
     * Get cached dashboard data
     */
    public function getCachedDashboardData(string $role, ?int $userId = null): ?array
    {
        $key = $this->generateCacheKey("dashboard_{$role}", ['user_id' => $userId]);
        return Cache::get($key);
    }

    /**
     * Cache attendance calculations
     */
    public function cacheAttendanceCalculation(string $type, array $params, $result): void
    {
        $key = $this->generateCacheKey("attendance_{$type}", $params);
        Cache::put($key, $result, self::ATTENDANCE_CACHE_DURATION);
    }

    /**
     * Get cached attendance calculation
     */
    public function getCachedAttendanceCalculation(string $type, array $params)
    {
        $key = $this->generateCacheKey("attendance_{$type}", $params);
        return Cache::get($key);
    }

    /**
     * Cache student data
     */
    public function cacheStudentData(int $studentId, string $dataType, $data): void
    {
        $key = $this->generateCacheKey("student_{$studentId}_{$dataType}");
        Cache::put($key, $data, self::STUDENT_CACHE_DURATION);
    }

    /**
     * Get cached student data
     */
    public function getCachedStudentData(int $studentId, string $dataType)
    {
        $key = $this->generateCacheKey("student_{$studentId}_{$dataType}");
        return Cache::get($key);
    }

    /**
     * Cache batch data
     */
    public function cacheBatchData(int $batchId, string $dataType, $data): void
    {
        $key = $this->generateCacheKey("batch_{$batchId}_{$dataType}");
        Cache::put($key, $data, self::BATCH_CACHE_DURATION);
    }

    /**
     * Get cached batch data
     */
    public function getCachedBatchData(int $batchId, string $dataType)
    {
        $key = $this->generateCacheKey("batch_{$batchId}_{$dataType}");
        return Cache::get($key);
    }

    /**
     * Cache report data
     */
    public function cacheReportData(string $reportType, array $params, $data): void
    {
        $key = $this->generateCacheKey("report_{$reportType}", $params);
        Cache::put($key, $data, self::REPORT_CACHE_DURATION);
    }

    /**
     * Get cached report data
     */
    public function getCachedReportData(string $reportType, array $params)
    {
        $key = $this->generateCacheKey("report_{$reportType}", $params);
        return Cache::get($key);
    }

    /**
     * Invalidate cache by pattern
     */
    public function invalidateByPattern(string $pattern): void
    {
        // For Redis cache store
        if (config('cache.default') === 'redis') {
            $redis = Cache::getRedis();
            $keys = $redis->keys("*{$pattern}*");
            if (!empty($keys)) {
                $redis->del($keys);
            }
        } else {
            // For other cache stores that don't support pattern matching,
            // we'll need to clear the entire cache or use a different approach
            // For now, we'll just log the pattern and skip invalidation
            Log::info("Cache invalidation requested for pattern: {$pattern} but current cache driver doesn't support pattern matching");
        }
    }

    /**
     * Invalidate user-specific cache
     */
    public function invalidateUserCache(int $userId): void
    {
        $this->invalidateByPattern("user_{$userId}");
    }

    /**
     * Invalidate branch-specific cache
     */
    public function invalidateBranchCache(int $branchId): void
    {
        $this->invalidateByPattern("branch_{$branchId}");
    }

    /**
     * Invalidate student-specific cache
     */
    public function invalidateStudentCache(int $studentId): void
    {
        $this->invalidateByPattern("student_{$studentId}");
    }

    /**
     * Invalidate batch-specific cache
     */
    public function invalidateBatchCache(int $batchId): void
    {
        $this->invalidateByPattern("batch_{$batchId}");
    }

    /**
     * Invalidate attendance-related cache
     */
    public function invalidateAttendanceCache(): void
    {
        $this->invalidateByPattern("attendance_");
        $this->invalidateByPattern("dashboard_");
    }

    /**
     * Cache with tags for better invalidation
     */
    public function cacheWithTags(array $tags, string $key, $data, int $duration): void
    {
        if (config('cache.default') === 'redis') {
            Cache::tags($tags)->put($key, $data, $duration);
        } else {
            // Fallback for cache stores that don't support tags
            Cache::put($key, $data, $duration);
        }
    }

    /**
     * Get cached data with tags
     */
    public function getCachedWithTags(array $tags, string $key)
    {
        if (config('cache.default') === 'redis') {
            return Cache::tags($tags)->get($key);
        } else {
            return Cache::get($key);
        }
    }

    /**
     * Remember with optimized caching
     */
    public function remember(string $key, int $duration, callable $callback, array $tags = [])
    {
        if (!empty($tags) && config('cache.default') === 'redis') {
            return Cache::tags($tags)->remember($key, $duration, $callback);
        }
        
        return Cache::remember($key, $duration, $callback);
    }

    /**
     * Get cache statistics
     */
    public function getCacheStats(): array
    {
        // This would depend on the cache driver
        return [
            'driver' => config('cache.default'),
            'prefix' => config('cache.prefix'),
            // Add more stats based on the cache driver
        ];
    }

    /**
     * Warm up frequently accessed cache
     */
    public function warmUpCache(): void
    {
        // Pre-load frequently accessed data
        $user = Auth::user();
        
        if ($user && $user->hasRole('owner')) {
            // Warm up owner dashboard cache - will be handled by DashboardService directly
            Log::info('Owner cache warmup requested');
        } elseif ($user && $user->hasRole('admin')) {
            // Warm up admin dashboard cache - will be handled by DashboardService directly
            Log::info('Admin cache warmup requested');
        }
    }
}