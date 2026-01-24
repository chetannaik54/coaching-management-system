<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\FeeRecord;
use App\Models\Fee;
use App\Models\Lead;
use App\Models\User;
use App\Observers\CacheInvalidationObserver;

class CacheServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register cache-related services
        $this->app->singleton(\App\Services\CacheService::class);
        $this->app->singleton(\App\Services\QueryOptimizationService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register model observers for cache invalidation
        Student::observe(CacheInvalidationObserver::class);
        Batch::observe(CacheInvalidationObserver::class);
        Attendance::observe(CacheInvalidationObserver::class);
        Enrollment::observe(CacheInvalidationObserver::class);
        FeeRecord::observe(CacheInvalidationObserver::class);
        Fee::observe(CacheInvalidationObserver::class);
        Lead::observe(CacheInvalidationObserver::class);
        User::observe(CacheInvalidationObserver::class);
    }
}