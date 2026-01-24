<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;
use Illuminate\Support\Facades\Cache;

class ClearPerformanceCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:clear-performance {--type=all}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear performance-related cache data';

    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        parent::__construct();
        $this->cacheService = $cacheService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->option('type');
        
        $this->info('Clearing performance cache...');
        
        switch ($type) {
            case 'dashboard':
                $this->clearDashboardCache();
                break;
            case 'attendance':
                $this->clearAttendanceCache();
                break;
            case 'student':
                $this->clearStudentCache();
                break;
            case 'batch':
                $this->clearBatchCache();
                break;
            case 'report':
                $this->clearReportCache();
                break;
            case 'all':
            default:
                $this->clearAllPerformanceCache();
                break;
        }
        
        $this->info('Performance cache cleared successfully!');
    }

    /**
     * Clear dashboard cache
     */
    protected function clearDashboardCache(): void
    {
        $this->info('Clearing dashboard cache...');
        $this->cacheService->invalidateByPattern('dashboard_');
    }

    /**
     * Clear attendance cache
     */
    protected function clearAttendanceCache(): void
    {
        $this->info('Clearing attendance cache...');
        $this->cacheService->invalidateAttendanceCache();
    }

    /**
     * Clear student cache
     */
    protected function clearStudentCache(): void
    {
        $this->info('Clearing student cache...');
        $this->cacheService->invalidateByPattern('student_');
    }

    /**
     * Clear batch cache
     */
    protected function clearBatchCache(): void
    {
        $this->info('Clearing batch cache...');
        $this->cacheService->invalidateByPattern('batch_');
    }

    /**
     * Clear report cache
     */
    protected function clearReportCache(): void
    {
        $this->info('Clearing report cache...');
        $this->cacheService->invalidateByPattern('report_');
    }

    /**
     * Clear all performance cache
     */
    protected function clearAllPerformanceCache(): void
    {
        $this->info('Clearing all performance cache...');
        
        $patterns = [
            'dashboard_',
            'attendance_',
            'student_',
            'batch_',
            'report_',
            'fee_collection',
            'revenue',
            'lead_'
        ];
        
        foreach ($patterns as $pattern) {
            $this->cacheService->invalidateByPattern($pattern);
        }
        
        // Also clear Laravel's default cache
        Cache::flush();
    }
}