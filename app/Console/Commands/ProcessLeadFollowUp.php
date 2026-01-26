<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\LeadAutomationService;
use Illuminate\Support\Facades\Log;

class ProcessLeadFollowUp extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-lead-followup';

    /**
     * The console command description.
     */
    protected $description = 'Process lead follow-up automation including reminders and overdue tasks';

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
        $this->info('Starting lead follow-up automation...');
        
        try {
            $this->leadAutomationService->processFollowUpAutomation();
            
            $this->info('Lead follow-up automation completed successfully.');
            
            Log::info('Lead follow-up automation command executed', [
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Lead follow-up automation failed: ' . $e->getMessage());
            
            Log::error('Lead follow-up automation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}