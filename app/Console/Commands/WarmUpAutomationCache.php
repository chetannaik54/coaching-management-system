<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AutomationCacheService;
use Illuminate\Support\Facades\Log;

class WarmUpAutomationCache extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:warm-cache';

    /**
     * The console command description.
     */
    protected $description = 'Warm up automation system caches for better performance';

    protected AutomationCacheService $cacheService;

    /**
     * Create a new command instance.
     */
    public function __construct(AutomationCacheService $cacheService)
    {
        parent::__construct();
        $this->cacheService = $cacheService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting cache warm-up process...');
        
        try {
            $this->cacheService->warmUpCaches();
            
            $this->info('Cache warm-up completed successfully.');
            
            Log::info('Cache warm-up command executed', [
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Cache warm-up failed: ' . $e->getMessage());
            
            Log::error('Cache warm-up command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}