<?php

namespace App\Jobs;

use App\Services\FeeReminderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ProcessFeeRemindersJob implements ShouldQueue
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
    public function handle(FeeReminderService $feeReminderService): void
    {
        Log::info('Fee reminders job started', [
            'date' => $this->date?->toDateString() ?? 'today',
        ]);

        try {
            $feeReminderService->processDailyFeeReminders($this->date);
            
            Log::info('Fee reminders job completed successfully');
        } catch (\Exception $e) {
            Log::error('Fee reminders job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Fee reminders job failed permanently', [
            'error' => $exception->getMessage(),
            'date' => $this->date?->toDateString() ?? 'today',
        ]);
    }
}