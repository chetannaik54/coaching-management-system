<?php

namespace App\Listeners;

use App\Events\AssignmentGraded;
use App\Services\AcademicAutomationService;
use App\Models\Test;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class AcademicAutomationListener implements ShouldQueue
{
    use InteractsWithQueue;

    protected AcademicAutomationService $academicAutomationService;

    /**
     * Create the event listener.
     */
    public function __construct(AcademicAutomationService $academicAutomationService)
    {
        $this->academicAutomationService = $academicAutomationService;
    }

    /**
     * Handle assignment graded event.
     */
    public function handle(AssignmentGraded $event): void
    {
        try {
            // For now, we'll focus on test results
            // Assignment automation can be added later
            Log::info('Assignment graded event received', [
                'assignment_id' => $event->assignment->id,
                'submission_id' => $event->submission->id,
            ]);
        } catch (\Exception $e) {
            Log::error('Academic automation failed', [
                'assignment_id' => $event->assignment->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle test result publication
     */
    public function handleTestPublication(Test $test): void
    {
        try {
            $this->academicAutomationService->processTestResultPublication($test);
        } catch (\Exception $e) {
            Log::error('Test result automation failed', [
                'test_id' => $test->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}