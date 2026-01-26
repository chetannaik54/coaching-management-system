<?php

namespace App\Listeners;

use App\Events\AttendanceMarked;
use App\Services\AttendanceAutomationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class AttendanceAutomationListener implements ShouldQueue
{
    use InteractsWithQueue;

    protected AttendanceAutomationService $attendanceAutomationService;

    /**
     * Create the event listener.
     */
    public function __construct(AttendanceAutomationService $attendanceAutomationService)
    {
        $this->attendanceAutomationService = $attendanceAutomationService;
    }

    /**
     * Handle the event.
     */
    public function handle(AttendanceMarked $event): void
    {
        try {
            $this->attendanceAutomationService->processAttendanceRecord($event->attendance);
        } catch (\Exception $e) {
            Log::error('Attendance automation failed', [
                'attendance_id' => $event->attendance->id,
                'error' => $e->getMessage(),
            ]);
            
            // Don't fail the job, just log the error
        }
    }
}