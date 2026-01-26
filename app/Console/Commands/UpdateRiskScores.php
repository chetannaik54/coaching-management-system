<?php

namespace App\Console\Commands;

use App\Services\RiskCalculationService;
use Illuminate\Console\Command;

class UpdateRiskScores extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'automation:update-risk-scores';

    /**
     * The console command description.
     */
    protected $description = 'Update risk scores for all students';

    protected RiskCalculationService $riskService;

    public function __construct(RiskCalculationService $riskService)
    {
        parent::__construct();
        $this->riskService = $riskService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting risk score updates...');

        try {
            $this->riskService->updateAllRiskScores();
            
            $this->info('✅ Risk scores updated successfully!');
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('❌ Failed to update risk scores: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}