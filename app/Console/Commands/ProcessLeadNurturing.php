<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\LeadAutomationService;
use Illuminate\Support\Facades\Log;

class ProcessLeadNurturing extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-lead-nurturing';

    /**
     * The console command description.
     */
    protected $description = 'Process lead nurturing automation with personalized messages';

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
        $this->info('Starting lead nurturing automation...');
        
        try {
            $this->leadAutomationService->processLeadNurturing();
            
            $this->info('Lead nurturing automation completed successfully.');
            
            Log::info('Lead nurturing automation command executed', [
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Lead nurturing automation failed: ' . $e->getMessage());
            
            Log::error('Lead nurturing automation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}