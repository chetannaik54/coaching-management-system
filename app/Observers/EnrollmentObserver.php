<?php

namespace App\Observers;

use App\Models\Enrollment;
use App\Services\BusinessAnalyticsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class EnrollmentObserver
{
    protected $analyticsService;

    public function __construct(BusinessAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    /**
     * Handle the Enrollment "created" event.
     */
    public function created(Enrollment $enrollment): void
    {
        $this->clearAnalyticsCache($enrollment);
        
        Log::info('Enrollment created - analytics cache cleared', [
            'enrollment_id' => $enrollment->id,
            'batch_id' => $enrollment->batch_id,
            'student_id' => $enrollment->student_id
        ]);
    }

    /**
     * Handle the Enrollment "updated" event.
     */
    public function updated(Enrollment $enrollment): void
    {
        // Check if status changed (especially to/from 'dropped')
        if ($enrollment->isDirty('status')) {
            $this->clearAnalyticsCache($enrollment);
            
            Log::info('Enrollment status changed - analytics cache cleared', [
                'enrollment_id' => $enrollment->id,
                'old_status' => $enrollment->getOriginal('status'),
                'new_status' => $enrollment->status,
                'batch_id' => $enrollment->batch_id
            ]);
        }
    }

    /**
     * Handle the Enrollment "deleted" event.
     */
    public function deleted(Enrollment $enrollment): void
    {
        $this->clearAnalyticsCache($enrollment);
        
        Log::info('Enrollment deleted - analytics cache cleared', [
            'enrollment_id' => $enrollment->id,
            'batch_id' => $enrollment->batch_id
        ]);
    }

    /**
     * Handle the Enrollment "restored" event.
     */
    public function restored(Enrollment $enrollment): void
    {
        $this->clearAnalyticsCache($enrollment);
        
        Log::info('Enrollment restored - analytics cache cleared', [
            'enrollment_id' => $enrollment->id,
            'batch_id' => $enrollment->batch_id
        ]);
    }

    /**
     * Handle the Enrollment "force deleted" event.
     */
    public function forceDeleted(Enrollment $enrollment): void
    {
        $this->clearAnalyticsCache($enrollment);
    }

    /**
     * Clear analytics cache for the enrollment's batch and branch
     */
    private function clearAnalyticsCache(Enrollment $enrollment): void
    {
        try {
            $batch = $enrollment->batch;
            
            if ($batch) {
                $this->analyticsService->clearAnalyticsCache($batch->branch_id, $batch->id);
                
                // Also clear batch-specific cache keys
                Cache::forget("batch_{$batch->id}_avg_attendance");
                Cache::forget("batch_{$batch->id}_seat_availability");
            }
        } catch (\Exception $e) {
            Log::error('Failed to clear analytics cache in EnrollmentObserver', [
                'error' => $e->getMessage(),
                'enrollment_id' => $enrollment->id
            ]);
        }
    }
}
