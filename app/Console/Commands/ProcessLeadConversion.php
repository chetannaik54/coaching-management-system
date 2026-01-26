<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\LeadAutomationService;
use Illuminate\Support\Facades\Log;

class ProcessLeadConversion extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-lead-conversion';

    /**
     * The console command description.
     */
    protected $description = 'Process lead conversion detection and auto-marking of conversions/drops';

    protected LeadAutomationService $leadAutomationService;

    /**
     * Create a new command instance.
     */
    public function __construct(LeadAutomationService $leadAutomationService)
    {
        parent::__construct();
        $this->leadAutomationService = $leadAutomationService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting lead conversion detection...');
        
        try {
            $this->leadAutomationService->processConversionDetection();
            
            $this->info('Lead conversion detection completed successfully.');
            
            Log::info('Lead conversion detection command executed', [
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Lead conversion detection failed: ' . $e->getMessage());
            
            Log::error('Lead conversion detection command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}