<?php

namespace App\Listeners;

use App\Events\AssignmentCreated;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class SendAssignmentNotification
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
    public function handle(AssignmentCreated $event): void
    {
        try {
            $this->notificationService->sendAssignmentNotification($event->assignment, 'new');
            
            Log::info('Assignment notification queued', [
                'assignment_id' => $event->assignment->id,
                'batch_id' => $event->assignment->batch_id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to queue assignment notification', [
                'assignment_id' => $event->assignment->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}