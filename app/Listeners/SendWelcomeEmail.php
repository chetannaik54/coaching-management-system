<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Registered;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class SendWelcomeEmail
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
    public function handle(Registered $event): void
    {
        try {
            $this->notificationService->sendWelcomeEmail($event->user);
            
            Log::info('Welcome email queued for new user', [
                'user_id' => $event->user->id,
                'email' => $event->user->email
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to queue welcome email', [
                'user_id' => $event->user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}