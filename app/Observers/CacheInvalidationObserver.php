<?php

namespace App\Observers;

use App\Services\CacheService;
use Illuminate\Database\Eloquent\Model;

class CacheInvalidationObserver
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Handle the model "created" event.
     */
    public function created(Model $model): void
    {
        $this->invalidateRelatedCache($model);
    }

    /**
     * Handle the model "updated" event.
     */
    public function updated(Model $model): void
    {
        $this->invalidateRelatedCache($model);
    }

    /**
     * Handle the model "deleted" event.
     */
    public function deleted(Model $model): void
    {
        $this->invalidateRelatedCache($model);
    }

    /**
     * Invalidate cache based on model type
     */
    protected function invalidateRelatedCache(Model $model): void
    {
        $modelClass = get_class($model);
        
        switch ($modelClass) {
            case 'App\Models\Student':
                $this->invalidateStudentCache($model);
                break;
                
            case 'App\Models\Batch':
                $this->invalidateBatchCache($model);
                break;
                
            case 'App\Models\Attendance':
                $this->invalidateAttendanceCache($model);
                break;
                
            case 'App\Models\Enrollment':
                $this->invalidateEnrollmentCache($model);
                break;
                
            case 'App\Models\FeeRecord':
            case 'App\Models\Fee':
                $this->invalidateFeeCache($model);
                break;
                
            case 'App\Models\Lead':
                $this->invalidateLeadCache($model);
                break;
                
            case 'App\Models\User':
                $this->invalidateUserCache($model);
                break;
        }
        
        // Always invalidate dashboard cache when any data changes
        $this->cacheService->invalidateByPattern('dashboard_');
    }

    /**
     * Invalidate student-related cache
     */
    protected function invalidateStudentCache($student): void
    {
        $this->cacheService->invalidateStudentCache($student->id);
        
        if ($student->branch_id) {
            $this->cacheService->invalidateBranchCache($student->branch_id);
        }
        
        // Invalidate batch cache for enrolled batches
        if ($student->batches) {
            foreach ($student->batches as $batch) {
                $this->cacheService->invalidateBatchCache($batch->id);
            }
        }
    }

    /**
     * Invalidate batch-related cache
     */
    protected function invalidateBatchCache($batch): void
    {
        $this->cacheService->invalidateBatchCache($batch->id);
        
        if ($batch->branch_id) {
            $this->cacheService->invalidateBranchCache($batch->branch_id);
        }
        
        if ($batch->teacher_id) {
            $this->cacheService->invalidateUserCache($batch->teacher_id);
        }
        
        // Invalidate student cache for enrolled students
        if ($batch->students) {
            foreach ($batch->students as $student) {
                $this->cacheService->invalidateStudentCache($student->id);
            }
        }
    }

    /**
     * Invalidate attendance-related cache
     */
    protected function invalidateAttendanceCache($attendance): void
    {
        $this->cacheService->invalidateAttendanceCache();
        
        if ($attendance->student_id) {
            $this->cacheService->invalidateStudentCache($attendance->student_id);
        }
        
        if ($attendance->batch_id) {
            $this->cacheService->invalidateBatchCache($attendance->batch_id);
        }
        
        if ($attendance->marked_by) {
            $this->cacheService->invalidateUserCache($attendance->marked_by);
        }
    }

    /**
     * Invalidate enrollment-related cache
     */
    protected function invalidateEnrollmentCache($enrollment): void
    {
        if ($enrollment->student_id) {
            $this->cacheService->invalidateStudentCache($enrollment->student_id);
        }
        
        if ($enrollment->batch_id) {
            $this->cacheService->invalidateBatchCache($enrollment->batch_id);
        }
    }

    /**
     * Invalidate fee-related cache
     */
    protected function invalidateFeeCache($fee): void
    {
        if ($fee->student_id) {
            $this->cacheService->invalidateStudentCache($fee->student_id);
        }
        
        // Invalidate fee collection cache
        $this->cacheService->invalidateByPattern('fee_collection');
        $this->cacheService->invalidateByPattern('revenue');
    }

    /**
     * Invalidate lead-related cache
     */
    protected function invalidateLeadCache($lead): void
    {
        if ($lead->branch_id) {
            $this->cacheService->invalidateBranchCache($lead->branch_id);
        }
        
        $this->cacheService->invalidateByPattern('lead_');
    }

    /**
     * Invalidate user-related cache
     */
    protected function invalidateUserCache($user): void
    {
        $this->cacheService->invalidateUserCache($user->id);
        
        if ($user->branch_id) {
            $this->cacheService->invalidateBranchCache($user->branch_id);
        }
    }
}