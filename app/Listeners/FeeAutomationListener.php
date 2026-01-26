<?php

namespace App\Listeners;

use App\Events\FeePaymentReceived;
use App\Services\FeeReminderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class FeeAutomationListener implements ShouldQueue
{
    use InteractsWithQueue;

    protected FeeReminderService $feeReminderService;

    /**
     * Create the event listener.
     */
    public function __construct(FeeReminderService $feeReminderService)
    {
        $this->feeReminderService = $feeReminderService;
    }

    /**
     * Handle the event.
     */
    public function handle(FeePaymentReceived $event): void
    {
        try {
            $this->feeReminderService->processFeePayment($event->fee);
        } catch (\Exception $e) {
            Log::error('Fee automation failed', [
                'fee_id' => $event->fee->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}