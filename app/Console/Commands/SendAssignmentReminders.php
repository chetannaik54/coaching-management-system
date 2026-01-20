<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Assignment;
use App\Services\NotificationService;
use Carbon\Carbon;

class SendAssignmentReminders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'notifications:assignment-reminders {--hours=24 : Hours before due date to send reminder}';

    /**
     * The console command description.
     */
    protected $description = 'Send assignment due reminders to students';

    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        parent::__construct();
        $this->notificationService = $notificationService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $hours = $this->option('hours');
        $this->info("Sending assignment reminders for assignments due in {$hours} hours...");

        // Find assignments due in the specified hours
        $targetTime = Carbon::now()->addHours($hours);
        
        $assignments = Assignment::where('due_date', '>=', $targetTime->copy()->subHour())
            ->where('due_date', '<=', $targetTime->copy()->addHour())
            ->where('status', 'active')
            ->get();

        $remindersSent = 0;

        foreach ($assignments as $assignment) {
            try {
                $this->notificationService->sendAssignmentDueReminder($assignment, $hours);
                $remindersSent++;
                $this->line("✓ Reminder sent for: {$assignment->title}");
            } catch (\Exception $e) {
                $this->error("✗ Failed to send reminder for: {$assignment->title} - {$e->getMessage()}");
            }
        }

        $this->info("Assignment reminders completed. Sent {$remindersSent} reminders for {$assignments->count()} assignments.");
        
        return Command::SUCCESS;
    }
}