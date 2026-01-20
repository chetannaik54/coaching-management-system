<?php

namespace App\Listeners;

use App\Events\AssignmentGraded;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class SendAssignmentGradedNotification
{
    protected $notificationService;

    /**
     * Create the event listener.
     */
    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle the event.
     */
    public function handle(AssignmentGraded $event): void
    {
        try {
            $this->notificationService->sendAssignmentGradedNotification($event->submission);
            
            Log::info('Assignment graded notification queued', [
                'submission_id' => $event->submission->id,
                'assignment_id' => $event->submission->assignment_id,
                'student_id' => $event->submission->student_id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to queue assignment graded notification', [
                'submission_id' => $event->submission->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}