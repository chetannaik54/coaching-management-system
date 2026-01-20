<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $method;
    protected $parameters;

    /**
     * Create a new job instance.
     */
    public function __construct($method, $parameters)
    {
        $this->method = $method;
        $this->parameters = $parameters;
    }

    /**
     * Execute the job.
     */
    public function handle(NotificationService $notificationService): void
    {
        try {
            // Call the notification service method with parameters
            call_user_func_array([$notificationService, $this->method], $this->parameters);
            
            Log::info('Notification job completed', [
                'method' => $this->method,
                'job_id' => $this->job->getJobId()
            ]);
        } catch (\Exception $e) {
            Log::error('Notification job failed', [
                'method' => $this->method,
                'error' => $e->getMessage(),
                'job_id' => $this->job->getJobId()
            ]);
            
            // Re-throw the exception to mark the job as failed
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Notification job permanently failed', [
            'method' => $this->method,
            'error' => $exception->getMessage(),
            'job_id' => $this->job->getJobId()
        ]);
    }
}