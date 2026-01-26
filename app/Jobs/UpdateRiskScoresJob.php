<?php

namespace App\Jobs;

use App\Services\RiskCalculationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class UpdateRiskScoresJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     */
    public function handle(RiskCalculationService $riskService): void
    {
        Log::info('Risk scores update job started');

        try {
            $riskService->updateAllRiskScores();
            
            Log::info('Risk scores update job completed successfully');
        } catch (\Exception $e) {
            Log::error('Risk scores update job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw $e; // Re-throw to mark job as failed
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Risk scores update job failed permanently', [
            'error' => $exception->getMessage(),
        ]);
    }
}