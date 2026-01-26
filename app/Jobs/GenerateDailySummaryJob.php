<?php

namespace App\Jobs;

use App\Services\DailySummaryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class GenerateDailySummaryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected ?Carbon $date;

    /**
     * Create a new job instance.
     */
    public function __construct(?Carbon $date = null)
    {
        $this->date = $date;
    }

    /**
     * Execute the job.
     */
    public function handle(DailySummaryService $summaryService): void
    {
        Log::info('Daily summary job started', [
            'date' => $this->date?->toDateString() ?? 'today',
        ]);

        try {
            $summaryService->generateDailySummaries($this->date);
            
            Log::info('Daily summary job completed successfully');
        } catch (\Exception $e) {
            Log::error('Daily summary job failed', [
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
        Log::error('Daily summary job failed permanently', [
            'error' => $exception->getMessage(),
            'date' => $this->date?->toDateString() ?? 'today',
        ]);
    }
}