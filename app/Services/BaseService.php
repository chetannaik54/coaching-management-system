<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;

abstract class BaseService
{
    /**
     * Cache key prefix for this service
     */
    protected string $cachePrefix = 'service';

    /**
     * Default cache TTL in seconds (1 hour)
     */
    protected int $cacheTtl = 3600;

    /**
     * Log an info message with service context
     */
    protected function logInfo(string $message, array $context = []): void
    {
        Log::info("[{$this->getServiceName()}] {$message}", $context);
    }

    /**
     * Log an error message with service context
     */
    protected function logError(string $message, array $context = []): void
    {
        Log::error("[{$this->getServiceName()}] {$message}", $context);
    }

    /**
     * Log a warning message with service context
     */
    protected function logWarning(string $message, array $context = []): void
    {
        Log::warning("[{$this->getServiceName()}] {$message}", $context);
    }

    /**
     * Get service name for logging
     */
    protected function getServiceName(): string
    {
        return class_basename(static::class);
    }

    /**
     * Generate cache key with service prefix
     */
    protected function getCacheKey(string $key): string
    {
        return "{$this->cachePrefix}:{$this->getServiceName()}:{$key}";
    }

    /**
     * Cache data with service-specific key
     */
    protected function cacheData(string $key, $data, ?int $ttl = null): mixed
    {
        $cacheKey = $this->getCacheKey($key);
        $ttl = $ttl ?? $this->cacheTtl;
        
        Cache::put($cacheKey, $data, $ttl);
        
        return $data;
    }

    /**
     * Get cached data
     */
    protected function getCachedData(string $key, $default = null): mixed
    {
        $cacheKey = $this->getCacheKey($key);
        
        return Cache::get($cacheKey, $default);
    }

    /**
     * Clear cached data
     */
    protected function clearCache(string $key): void
    {
        $cacheKey = $this->getCacheKey($key);
        Cache::forget($cacheKey);
    }

    /**
     * Clear all cache for this service
     */
    protected function clearAllCache(): void
    {
        $pattern = "{$this->cachePrefix}:{$this->getServiceName()}:*";
        
        // Note: This is a simplified implementation
        // In production, you might want to use Redis SCAN or similar
        Cache::flush();
    }

    /**
     * Validate required fields in data array
     */
    protected function validateRequiredFields(array $data, array $requiredFields): void
    {
        $missing = array_diff($requiredFields, array_keys($data));
        
        if (!empty($missing)) {
            throw new \InvalidArgumentException(
                "Missing required fields: " . implode(', ', $missing)
            );
        }
    }

    /**
     * Filter data to only include allowed fields
     */
    protected function filterAllowedFields(array $data, array $allowedFields): array
    {
        return array_intersect_key($data, array_flip($allowedFields));
    }

    /**
     * Handle service exceptions with logging
     */
    protected function handleException(\Exception $e, string $operation): void
    {
        $this->logError("Error in {$operation}: {$e->getMessage()}", [
            'exception' => $e,
            'operation' => $operation
        ]);
        
        throw $e;
    }

    /**
     * Execute operation with error handling and logging
     */
    protected function executeWithLogging(callable $operation, string $operationName): mixed
    {
        try {
            $this->logInfo("Starting {$operationName}");
            
            $result = $operation();
            
            $this->logInfo("Completed {$operationName}");
            
            return $result;
        } catch (\Exception $e) {
            $this->handleException($e, $operationName);
        }
    }

    /**
     * Convert collection to array with optional transformation
     */
    protected function collectionToArray(Collection $collection, ?callable $transformer = null): array
    {
        if ($transformer) {
            return $collection->map($transformer)->toArray();
        }
        
        return $collection->toArray();
    }

    /**
     * Check if user has required permissions for operation
     */
    protected function checkPermissions($user, array $permissions): bool
    {
        if (!$user) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (!$user->can($permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Ensure user has required permissions or throw exception
     */
    protected function requirePermissions($user, array $permissions): void
    {
        if (!$this->checkPermissions($user, $permissions)) {
            throw new \UnauthorizedHttpException(
                'Insufficient permissions for this operation'
            );
        }
    }
}