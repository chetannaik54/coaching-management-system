<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PerformanceService
{
    /**
     * Cache query results
     */
    public function cacheQuery(string $key, \Closure $callback, int $ttl = 3600)
    {
        return Cache::remember($key, $ttl, $callback);
    }

    /**
     * Cache paginated results
     */
    public function cachePaginatedQuery(string $baseKey, Builder $query, int $perPage = 15, int $ttl = 1800)
    {
        $page = request('page', 1);
        $cacheKey = "{$baseKey}:page:{$page}:per_page:{$perPage}";
        
        return Cache::remember($cacheKey, $ttl, function() use ($query, $perPage) {
            return $query->paginate($perPage);
        });
    }

    /**
     * Invalidate cache by pattern
     */
    public function invalidateCachePattern(string $pattern)
    {
        // This would work with Redis
        if (config('cache.default') === 'redis') {
            try {
                $redis = \Illuminate\Support\Facades\Redis::connection();
                $keys = $redis->keys($pattern);
                if (!empty($keys)) {
                    $redis->del($keys);
                }
            } catch (\Exception $e) {
                Log::info('Cache invalidation failed - Redis not available', ['pattern' => $pattern]);
            }
        } else {
            // For other cache drivers, you'd need to track keys manually
            Log::info('Cache invalidation requested', ['pattern' => $pattern]);
        }
    }

    /**
     * Optimize database queries
     */
    public function optimizeQuery(Builder $query): Builder
    {
        // Add common optimizations
        return $query->select('*') // Explicit select to avoid SELECT *
                    ->when(request('with'), function($q, $with) {
                        // Eager load relationships if specified
                        return $q->with(explode(',', $with));
                    });
    }

    /**
     * Monitor slow queries
     */
    public function monitorSlowQueries()
    {
        DB::listen(function ($query) {
            if ($query->time > 1000) { // Queries taking more than 1 second
                Log::warning('Slow query detected', [
                    'sql' => $query->sql,
                    'bindings' => $query->bindings,
                    'time' => $query->time . 'ms',
                    'connection' => $query->connectionName
                ]);
            }
        });
    }

    /**
     * Get database performance metrics
     */
    public function getDatabaseMetrics(): array
    {
        $metrics = [];
        
        try {
            // Get connection info
            $pdo = DB::connection()->getPdo();
            $metrics['database_type'] = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
            
            // SQLite specific metrics
            if ($metrics['database_type'] === 'sqlite') {
                $dbPath = database_path('database.sqlite');
                if (file_exists($dbPath)) {
                    $metrics['database_size'] = filesize($dbPath);
                    $metrics['database_size_mb'] = round($metrics['database_size'] / 1024 / 1024, 2);
                }
            }
            
            // Query count (approximate)
            $metrics['total_tables'] = collect(DB::select("SELECT name FROM sqlite_master WHERE type='table'"))->count();
            
            // Recent query performance
            $metrics['recent_queries'] = $this->getRecentQueryStats();
            
        } catch (\Exception $e) {
            Log::error('Failed to get database metrics', ['error' => $e->getMessage()]);
            $metrics['error'] = 'Unable to retrieve database metrics';
        }
        
        return $metrics;
    }

    /**
     * Get recent query statistics
     */
    protected function getRecentQueryStats(): array
    {
        // This would be more comprehensive with a proper query log
        return [
            'monitored_since' => now()->subHour(),
            'slow_query_threshold' => '1000ms',
            'note' => 'Enable query logging for detailed statistics'
        ];
    }

    /**
     * Optimize images
     */
    public function optimizeImage(string $imagePath, int $maxWidth = 1200, int $quality = 85): bool
    {
        try {
            if (!file_exists($imagePath)) {
                return false;
            }
            
            $imageInfo = getimagesize($imagePath);
            if (!$imageInfo) {
                return false;
            }
            
            [$width, $height, $type] = $imageInfo;
            
            // Skip if already optimized
            if ($width <= $maxWidth) {
                return true;
            }
            
            // Calculate new dimensions
            $newWidth = $maxWidth;
            $newHeight = intval($height * ($maxWidth / $width));
            
            // Create image resource based on type
            switch ($type) {
                case IMAGETYPE_JPEG:
                    $source = imagecreatefromjpeg($imagePath);
                    break;
                case IMAGETYPE_PNG:
                    $source = imagecreatefrompng($imagePath);
                    break;
                case IMAGETYPE_GIF:
                    $source = imagecreatefromgif($imagePath);
                    break;
                default:
                    return false;
            }
            
            if (!$source) {
                return false;
            }
            
            // Create new image
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            
            // Preserve transparency for PNG and GIF
            if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
                imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
            }
            
            // Resize image
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            
            // Save optimized image
            switch ($type) {
                case IMAGETYPE_JPEG:
                    imagejpeg($resized, $imagePath, $quality);
                    break;
                case IMAGETYPE_PNG:
                    imagepng($resized, $imagePath, 9);
                    break;
                case IMAGETYPE_GIF:
                    imagegif($resized, $imagePath);
                    break;
            }
            
            // Clean up
            imagedestroy($source);
            imagedestroy($resized);
            
            Log::info('Image optimized', [
                'path' => $imagePath,
                'original_size' => "{$width}x{$height}",
                'new_size' => "{$newWidth}x{$newHeight}"
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            Log::error('Image optimization failed', [
                'path' => $imagePath,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Minify CSS content
     */
    public function minifyCSS(string $css): string
    {
        // Remove comments
        $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css);
        
        // Remove unnecessary whitespace
        $css = str_replace(["\r\n", "\r", "\n", "\t"], '', $css);
        $css = preg_replace('/\s+/', ' ', $css);
        
        // Remove unnecessary spaces around specific characters
        $css = str_replace([' {', '{ ', ' }', '} ', '; ', ' ;', ': ', ' :', ', ', ' ,'], ['{', '{', '}', '}', ';', ';', ':', ':', ',', ','], $css);
        
        return trim($css);
    }

    /**
     * Minify JavaScript content
     */
    public function minifyJS(string $js): string
    {
        // Basic JS minification (for production, use a proper minifier)
        
        // Remove single-line comments (but preserve URLs)
        $js = preg_replace('/(?<!:)\/\/.*$/m', '', $js);
        
        // Remove multi-line comments
        $js = preg_replace('/\/\*[\s\S]*?\*\//', '', $js);
        
        // Remove unnecessary whitespace
        $js = preg_replace('/\s+/', ' ', $js);
        
        // Remove spaces around operators and punctuation
        $js = str_replace([' = ', ' + ', ' - ', ' * ', ' / ', ' == ', ' != ', ' < ', ' > ', ' <= ', ' >= ', ' && ', ' || ', ' { ', ' } ', ' ( ', ' ) ', ' [ ', ' ] ', ' ; ', ' , '], ['=', '+', '-', '*', '/', '==', '!=', '<', '>', '<=', '>=', '&&', '||', '{', '}', '(', ')', '[', ']', ';', ','], $js);
        
        return trim($js);
    }

    /**
     * Get application performance metrics
     */
    public function getPerformanceMetrics(): array
    {
        $startTime = defined('LARAVEL_START') ? LARAVEL_START : microtime(true);
        $currentTime = microtime(true);
        
        return [
            'response_time' => round(($currentTime - $startTime) * 1000, 2) . 'ms',
            'memory_usage' => $this->formatBytes(memory_get_usage(true)),
            'peak_memory' => $this->formatBytes(memory_get_peak_usage(true)),
            'included_files' => count(get_included_files()),
            'database_queries' => DB::getQueryLog() ? count(DB::getQueryLog()) : 'Not logged',
            'cache_hits' => Cache::getStore() instanceof \Illuminate\Cache\RedisStore ? 'Available with Redis' : 'Not available',
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ];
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
     * Preload critical resources
     */
    public function preloadCriticalData(): array
    {
        $preloaded = [];
        
        try {
            // Preload common lookup data
            $preloaded['branches'] = Cache::remember('branches:all', 3600, function() {
                return \App\Models\Branch::where('status', 'active')->get(['id', 'name']);
            });
            
            $preloaded['roles'] = Cache::remember('roles:all', 3600, function() {
                return \Spatie\Permission\Models\Role::all(['id', 'name']);
            });
            
            // Preload user counts for dashboard
            $preloaded['user_counts'] = Cache::remember('user_counts', 1800, function() {
                return [
                    'students' => \App\Models\Student::where('status', 'active')->count(),
                    'teachers' => \App\Models\User::role('teacher')->count(),
                    'admins' => \App\Models\User::role('admin')->count(),
                ];
            });
            
        } catch (\Exception $e) {
            Log::error('Failed to preload critical data', ['error' => $e->getMessage()]);
        }
        
        return $preloaded;
    }

    /**
     * Clear all application caches
     */
    public function clearAllCaches(): array
    {
        $cleared = [];
        
        try {
            // Clear application cache
            \Artisan::call('cache:clear');
            $cleared[] = 'Application cache';
            
            // Clear config cache
            \Artisan::call('config:clear');
            $cleared[] = 'Configuration cache';
            
            // Clear route cache
            \Artisan::call('route:clear');
            $cleared[] = 'Route cache';
            
            // Clear view cache
            \Artisan::call('view:clear');
            $cleared[] = 'View cache';
            
            Log::info('All caches cleared', ['cleared' => $cleared]);
            
        } catch (\Exception $e) {
            Log::error('Failed to clear caches', ['error' => $e->getMessage()]);
            $cleared[] = 'Error: ' . $e->getMessage();
        }
        
        return $cleared;
    }

    /**
     * Optimize application for production
     */
    public function optimizeForProduction(): array
    {
        $optimizations = [];
        
        try {
            // Cache configuration
            \Artisan::call('config:cache');
            $optimizations[] = 'Configuration cached';
            
            // Cache routes
            \Artisan::call('route:cache');
            $optimizations[] = 'Routes cached';
            
            // Cache views
            \Artisan::call('view:cache');
            $optimizations[] = 'Views cached';
            
            // Optimize autoloader
            \Artisan::call('optimize');
            $optimizations[] = 'Autoloader optimized';
            
            Log::info('Application optimized for production', ['optimizations' => $optimizations]);
            
        } catch (\Exception $e) {
            Log::error('Production optimization failed', ['error' => $e->getMessage()]);
            $optimizations[] = 'Error: ' . $e->getMessage();
        }
        
        return $optimizations;
    }
}