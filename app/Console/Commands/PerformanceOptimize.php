<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PerformanceService;
use App\Services\MonitoringService;

class PerformanceOptimize extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'performance:optimize {--clear-cache : Clear all caches before optimizing} {--production : Apply production optimizations}';

    /**
     * The console command description.
     */
    protected $description = 'Optimize application performance';

    protected $performanceService;
    protected $monitoringService;

    public function __construct(PerformanceService $performanceService, MonitoringService $monitoringService)
    {
        parent::__construct();
        $this->performanceService = $performanceService;
        $this->monitoringService = $monitoringService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting performance optimization...');
        
        $startTime = microtime(true);
        $optimizations = [];

        // Clear caches if requested
        if ($this->option('clear-cache')) {
            $this->line('Clearing existing caches...');
            $cleared = $this->performanceService->clearAllCaches();
            $optimizations['cache_cleared'] = $cleared;
            $this->info('✓ Caches cleared');
        }

        // Apply production optimizations if requested
        if ($this->option('production')) {
            $this->line('Applying production optimizations...');
            $prodOptimizations = $this->performanceService->optimizeForProduction();
            $optimizations['production'] = $prodOptimizations;
            $this->info('✓ Production optimizations applied');
        }

        // Preload critical data
        $this->line('Preloading critical data...');
        $preloaded = $this->performanceService->preloadCriticalData();
        $optimizations['preloaded'] = array_keys($preloaded);
        $this->info('✓ Critical data preloaded');

        // Database optimization suggestions
        $this->line('Analyzing database performance...');
        $dbMetrics = $this->performanceService->getDatabaseMetrics();
        $optimizations['database'] = $dbMetrics;
        $this->info('✓ Database metrics collected');

        // Enable slow query monitoring
        $this->line('Enabling slow query monitoring...');
        $this->performanceService->monitorSlowQueries();
        $this->info('✓ Slow query monitoring enabled');

        // Generate performance report
        $this->line('Generating performance report...');
        $performanceMetrics = $this->performanceService->getPerformanceMetrics();
        $optimizations['metrics'] = $performanceMetrics;

        $endTime = microtime(true);
        $optimizationTime = round(($endTime - $startTime) * 1000, 2);

        // Display results
        $this->displayOptimizationResults($optimizations, $optimizationTime);

        $this->info('Performance optimization completed in ' . $optimizationTime . 'ms');
        
        return Command::SUCCESS;
    }

    /**
     * Display optimization results
     */
    protected function displayOptimizationResults(array $optimizations, float $time): void
    {
        $this->newLine();
        $this->info('=== Performance Optimization Results ===');
        
        // Cache operations
        if (isset($optimizations['cache_cleared'])) {
            $this->line('<fg=yellow>Cache Operations:</fg=yellow>');
            foreach ($optimizations['cache_cleared'] as $operation) {
                $this->line("  ✓ {$operation}");
            }
        }

        // Production optimizations
        if (isset($optimizations['production'])) {
            $this->line('<fg=green>Production Optimizations:</fg=green>');
            foreach ($optimizations['production'] as $optimization) {
                $this->line("  ✓ {$optimization}");
            }
        }

        // Preloaded data
        if (isset($optimizations['preloaded'])) {
            $this->line('<fg=cyan>Preloaded Data:</fg=cyan>');
            foreach ($optimizations['preloaded'] as $item) {
                $this->line("  ✓ {$item}");
            }
        }

        // Performance metrics
        if (isset($optimizations['metrics'])) {
            $this->newLine();
            $this->line('<fg=magenta>Current Performance Metrics:</fg=magenta>');
            $metrics = $optimizations['metrics'];
            
            $this->line("  Memory Usage: {$metrics['memory_usage']}");
            $this->line("  Peak Memory: {$metrics['peak_memory']}");
            $this->line("  Response Time: {$metrics['response_time']}");
            $this->line("  Included Files: {$metrics['included_files']}");
            $this->line("  PHP Version: {$metrics['php_version']}");
            $this->line("  Laravel Version: {$metrics['laravel_version']}");
        }

        // Database metrics
        if (isset($optimizations['database'])) {
            $this->newLine();
            $this->line('<fg=blue>Database Information:</fg=blue>');
            $db = $optimizations['database'];
            
            if (isset($db['database_type'])) {
                $this->line("  Database Type: {$db['database_type']}");
            }
            if (isset($db['database_size_mb'])) {
                $this->line("  Database Size: {$db['database_size_mb']} MB");
            }
            if (isset($db['total_tables'])) {
                $this->line("  Total Tables: {$db['total_tables']}");
            }
        }

        $this->newLine();
        $this->info("Total optimization time: {$time}ms");
        
        // Recommendations
        $this->displayRecommendations();
    }

    /**
     * Display performance recommendations
     */
    protected function displayRecommendations(): void
    {
        $this->newLine();
        $this->line('<fg=yellow>=== Performance Recommendations ===</fg=yellow>');
        
        $recommendations = [
            'Enable Redis for caching in production',
            'Set up database query caching',
            'Implement CDN for static assets',
            'Enable gzip compression on web server',
            'Optimize images before upload',
            'Use lazy loading for large datasets',
            'Monitor slow queries regularly',
            'Set up application monitoring (APM)',
            'Configure proper database indexes',
            'Use queue workers for heavy tasks'
        ];

        foreach ($recommendations as $recommendation) {
            $this->line("  → {$recommendation}");
        }

        $this->newLine();
        $this->info('💡 Run this command with --production flag for production environment');
        $this->info('💡 Use --clear-cache to clear all caches before optimization');
        
        $this->newLine();
        $this->line('<fg=cyan>Monitoring Commands:</fg=cyan>');
        $this->line('  php artisan system:health     - Check system health');
        $this->line('  php artisan performance:monitor - Monitor performance');
        $this->line('  php artisan security:scan      - Run security scan');
    }
}