<?php

namespace App\Listeners;

use App\Events\StudentEnrolled;
use App\Events\AttendanceMarked;
use App\Services\BusinessAnalyticsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class UpdateBusinessAnalytics implements ShouldQueue
{
    use InteractsWithQueue;

    protected $analyticsService;

    /**
     * Create the event listener.
     */
    public function __construct(BusinessAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    /**
     * Handle student enrollment events.
     */
    public function handleStudentEnrolled(StudentEnrolled $event): void
    {
        try {
            // Clear analytics cache for the affected batch and branch
            $enrollment = $event->enrollment;
            $batch = $enrollment->batch;
            
            if ($batch) {
                $this->analyticsService->clearAnalyticsCache($batch->branch_id, $batch->id);
                
                Log::info('Analytics cache cleared for enrollment', [
                    'enrollment_id' => $enrollment->id,
                    'batch_id' => $batch->id,
                    'branch_id' => $batch->branch_id
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to update analytics for student enrollment', [
                'error' => $e->getMessage(),
                'enrollment_id' => $event->enrollment->id ?? null
            ]);
        }
    }

    /**
     * Handle attendance marking events.
     */
    public function handleAttendanceMarked(AttendanceMarked $event): void
    {
        try {
            // Clear analytics cache for the affected batch and branch
            $attendance = $event->attendance;
            $batch = $attendance->batch;
            
            if ($batch) {
                $this->analyticsService->clearAnalyticsCache($batch->branch_id, $batch->id);
                
                Log::info('Analytics cache cleared for attendance', [
                    'attendance_id' => $attendance->id,
                    'batch_id' => $batch->id,
                    'branch_id' => $batch->branch_id
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to update analytics for attendance', [
                'error' => $e->getMessage(),
                'attendance_id' => $event->attendance->id ?? null
            ]);
        }
    }

    /**
     * Handle the event.
     */
    public function handle($event): void
    {
        if ($event instanceof StudentEnrolled) {
            $this->handleStudentEnrolled($event);
        } elseif ($event instanceof AttendanceMarked) {
            $this->handleAttendanceMarked($event);
        }
    }
}