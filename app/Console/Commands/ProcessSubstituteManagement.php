<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SubstituteManagementService;
use Illuminate\Support\Facades\Log;

class ProcessSubstituteManagement extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:process-substitute-management';

    /**
     * The console command description.
     */
    protected $description = 'Process substitute arrangements for approved teacher leaves';

    protected SubstituteManagementService $substituteManagementService;

    /**
     * Create a new command instance.
     */
    public function __construct(SubstituteManagementService $substituteManagementService)
    {
        parent::__construct();
        $this->substituteManagementService = $substituteManagementService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting substitute management automation...');
        
        try {
            $this->substituteManagementService->processSubstituteArrangements();
            
            $this->info('Substitute management automation completed successfully.');
            
            Log::info('Substitute management automation command executed', [
                'executed_at' => now(),
            ]);
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Substitute management automation failed: ' . $e->getMessage());
            
            Log::error('Substitute management automation command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return Command::FAILURE;
        }
    }
}