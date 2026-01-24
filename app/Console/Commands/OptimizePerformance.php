<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PerformanceService;
use App\Services\CacheService;

class OptimizePerformance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'system:optimize-performance {--report : Generate performance report}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Optimize system performance by cleaning cache, optimizing database, and warming up cache';

    protected PerformanceService $performanceService;
    protected CacheService $cacheService;

    public function __construct(PerformanceService $performanceService, CacheService $cacheService)
    {
        parent::__construct();
        $this->performanceService = $performanceService;
        $this->cacheService = $cacheService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting system performance optimization...');
        
        if ($this->option('report')) {
            $this->generatePerformanceReport();
            return;
        }
        
        // Run optimization
        $results = $this->performanceService->optimizePerformance();
        
        $this->info('Performance optimization completed!');
        
        // Display results
        foreach ($results as $operation => $result) {
            if ($result['status'] === 'success') {
                $this->info("✓ {$operation}: " . ($result['message'] ?? 'Completed successfully'));
            } else {
                $this->error("✗ {$operation}: " . ($result['message'] ?? 'Failed'));
            }
        }
        
        // Show performance metrics
        $this->showPerformanceMetrics();
    }

    /**
     * Generate and display performance report
     */
    protected function generatePerformanceReport(): void
    {
        $this->info('Generating performance report...');
        
        $report = $this->performanceService->generatePerformanceReport();
        
        $this->info('Performance Report Generated at: ' . $report['generated_at']);
        $this->info('Overall Status: ' . strtoupper($report['summary']['overall_status']));
        
        $this->info("\nRecommendations:");
        foreach ($report['summary']['recommendations'] as $recommendation) {
            $this->line("• {$recommendation}");
        }
        
        if (isset($report['metrics']['today'])) {
            $today = $report['metrics']['today'];
            $this->info("\nToday's Query Statistics:");
            $this->line("Total Queries: " . ($today['total_queries'] ?? 0));
            $this->line("Average Time: " . round($today['average_time'] ?? 0, 2) . "ms");
            $this->line("Slow Queries: " . ($today['slow_queries'] ?? 0));
        }
        
        if (isset($report['metrics']['cache_stats'])) {
            $cache = $report['metrics']['cache_stats'];
            $this->info("\nCache Statistics:");
            $this->line("Driver: " . ($cache['driver'] ?? 'N/A'));
            $this->line("Hit Rate: " . ($cache['hit_rate'] ?? 0) . "%");
        }
        
        if (isset($report['metrics']['memory_usage'])) {
            $memory = $report['metrics']['memory_usage'];
            $this->info("\nMemory Usage:");
            $this->line("Current: " . $this->formatBytes($memory['current']));
            $this->line("Peak: " . $this->formatBytes($memory['peak']));
            $this->line("Limit: " . ($memory['limit'] ?? 'N/A'));
        }
    }

    /**
     * Show current performance metrics
     */
    protected function showPerformanceMetrics(): void
    {
        $metrics = $this->performanceService->getPerformanceMetrics();
        
        $this->info("\nCurrent Performance Metrics:");
        
        if (isset($metrics['today']['total_queries'])) {
            $this->line("Queries Today: " . $metrics['today']['total_queries']);
        }
        
        if (isset($metrics['cache_stats']['driver'])) {
            $this->line("Cache Driver: " . $metrics['cache_stats']['driver']);
        }
        
        $this->line("Memory Usage: " . $this->formatBytes(memory_get_usage(true)));
        $this->line("Peak Memory: " . $this->formatBytes(memory_get_peak_usage(true)));
    }

    /**
     * Format bytes to human readable format
     */
    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}