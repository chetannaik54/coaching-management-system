<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\LeadAutomationService;
use Illuminate\Support\Facades\Log;

class ProcessLeadCapture extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-lead-capture';

    /**
     * The console command description.
     */
    protected $description = 'Process new lead capture automation including welcome messages and assignment';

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
        $this->info('Starting lead capture automation...');
        
        try {
            $this->leadAutomationService->processLeadCapture();
            
            $this->info('Lead capture automation completed successfully.');
            
            Log::info('Lead capture automation command executed', [
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Lead capture automation failed: ' . $e->getMessage());
            
            Log::error('Lead capture automation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}