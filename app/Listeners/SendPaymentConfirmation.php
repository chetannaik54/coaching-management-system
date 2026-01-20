<?php

namespace App\Listeners;

use App\Events\PaymentCompleted;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class SendPaymentConfirmation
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
    public function handle(PaymentCompleted $event): void
    {
        try {
            $this->notificationService->sendPaymentConfirmation($event->payment);
            
            Log::info('Payment confirmation email queued', [
                'payment_id' => $event->payment->id,
                'student_id' => $event->payment->student_id
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to queue payment confirmation email', [
                'payment_id' => $event->payment->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}