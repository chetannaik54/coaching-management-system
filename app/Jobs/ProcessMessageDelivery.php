<?php

namespace App\Jobs;

use App\Models\MessageRecipient;
use App\Services\NotificationChannelService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class ProcessMessageDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $recipient;
    public $tries = 3;
    public $backoff = [60, 300, 900]; // 1 minute, 5 minutes, 15 minutes

    /**
     * Create a new job instance.
     */
    public function __construct(MessageRecipient $recipient)
    {
        $this->recipient = $recipient;
        $this->onQueue('messages');
    }

    /**
     * Execute the job.
     */
    public function handle(NotificationChannelService $channelService): void
    {
        try {
            // Skip if already delivered
            if ($this->recipient->delivery_status === 'delivered') {
                return;
            }

            // Mark as processing
            $this->recipient->update([
                'delivery_status' => 'processing',
                'processed_at' => now(),
            ]);

            $success = false;

            switch ($this->recipient->contact_method) {
                case 'sms':
                    $success = $channelService->sendSMS($this->recipient);
                    break;
                case 'whatsapp':
                    $success = $channelService->sendWhatsApp($this->recipient);
                    break;
                case 'email':
                    $success = $this->sendEmail();
                    break;
                default:
                    throw new Exception('Unsupported contact method: ' . $this->recipient->contact_method);
            }

            if ($success) {
                $this->recipient->markAsDelivered();
                Log::info('Message delivered successfully', [
                    'recipient_id' => $this->recipient->id,
                    'contact_method' => $this->recipient->contact_method,
                ]);
            } else {
                throw new Exception('Message delivery failed');
            }

        } catch (Exception $e) {
            $this->recipient->markAsFailed($e->getMessage());
            
            Log::error('Message delivery job failed', [
                'recipient_id' => $this->recipient->id,
                'contact_method' => $this->recipient->contact_method,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }

    /**
     * Send email notification
     */
    private function sendEmail(): bool
    {
        try {
            $user = $this->recipient->user;
            $message = $this->recipient->message;

            // Send email using Laravel's mail system
            \Mail::to($user->email)->send(new \App\Mail\SystemMessage($message));

            return true;
        } catch (Exception $e) {
            Log::error('Email sending failed', [
                'recipient_id' => $this->recipient->id,
                'email' => $this->recipient->contact_address,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        $this->recipient->update([
            'delivery_status' => 'failed',
            'delivery_error' => $exception->getMessage(),
            'failed_at' => now(),
        ]);

        Log::error('Message delivery job permanently failed', [
            'recipient_id' => $this->recipient->id,
            'contact_method' => $this->recipient->contact_method,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return [
            'message:' . $this->recipient->message_id,
            'recipient:' . $this->recipient->id,
            'method:' . $this->recipient->contact_method,
        ];
    }
}