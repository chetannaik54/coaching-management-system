<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ClassLoggingService;
use Illuminate\Support\Facades\Log;

class ProcessClassLogging extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-class-logging {--date= : Process for specific date (Y-m-d format)}';

    /**
     * The console command description.
     */
    protected $description = 'Process end-of-class triggers and send logging prompts to teachers';

    protected ClassLoggingService $classLoggingService;

    /**
     * Create a new command instance.
     */
    public function __construct(ClassLoggingService $classLoggingService)
    {
        parent::__construct();
        $this->classLoggingService = $classLoggingService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting class logging automation...');
        
        try {
            $date = $this->option('date') ? \Carbon\Carbon::parse($this->option('date')) : null;
            
            $this->classLoggingService->processEndOfClassTriggers($date);
            
            $this->info('Class logging automation completed successfully.');
            
            Log::info('Class logging automation command executed', [
                'date' => $date?->toDateString() ?? 'today',
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Class logging automation failed: ' . $e->getMessage());
            
            Log::error('Class logging automation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}