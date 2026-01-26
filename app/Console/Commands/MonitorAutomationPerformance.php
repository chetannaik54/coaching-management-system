<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AutomationPerformanceService;
use Illuminate\Support\Facades\Log;

class MonitorAutomationPerformance extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:monitor-performance';

    /**
     * The console command description.
     */
    protected $description = 'Monitor automation system performance and send alerts if needed';

    protected AutomationPerformanceService $performanceService;

    /**
     * Create a new command instance.
     */
    public function __construct(AutomationPerformanceService $performanceService)
    {
        parent::__construct();
        $this->performanceService = $performanceService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting automation performance monitoring...');
        
        try {
            $this->performanceService->monitorPerformance();
            
            $this->info('Performance monitoring completed successfully.');
            
            Log::info('Performance monitoring command executed', [
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Performance monitoring failed: ' . $e->getMessage());
            
            Log::error('Performance monitoring command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}