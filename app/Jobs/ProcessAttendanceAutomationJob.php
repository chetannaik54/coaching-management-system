<?php

namespace App\Jobs;

use App\Services\AttendanceAutomationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ProcessAttendanceAutomationJob implements ShouldQueue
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
    public function handle(AttendanceAutomationService $attendanceService): void
    {
        Log::info('Attendance automation job started', [
            'date' => $this->date?->toDateString() ?? 'today',
        ]);

        try {
            $attendanceService->processDailyAttendanceSummary($this->date);
            
            Log::info('Attendance automation job completed successfully');
        } catch (\Exception $e) {
            Log::error('Attendance automation job failed', [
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
        Log::error('Attendance automation job failed permanently', [
            'error' => $exception->getMessage(),
            'date' => $this->date?->toDateString() ?? 'today',
        ]);
    }
}