<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Student;
use App\Services\NotificationService;

class SendAttendanceAlerts extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'notifications:attendance-alerts {--threshold=75 : Attendance percentage threshold}';

    /**
     * The console command description.
     */
    protected $description = 'Send attendance alerts to students with low attendance';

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
        $threshold = $this->option('threshold');
        $this->info("Sending attendance alerts for students below {$threshold}% attendance...");

        $students = Student::where('status', 'active')->get();
        $alertsSent = 0;

        foreach ($students as $student) {
            // Calculate attendance percentage for the current month
            $attendancePercentage = $student->getAttendancePercentage(
                null, // all batches
                now()->startOfMonth(),
                now()
            );

            if ($attendancePercentage < $threshold && $attendancePercentage > 0) {
                try {
                    $this->notificationService->sendAttendanceAlert($student, $attendancePercentage, $threshold);
                    $alertsSent++;
                    $this->line("✓ Alert sent to: {$student->name} ({$attendancePercentage}% attendance)");
                } catch (\Exception $e) {
                    $this->error("✗ Failed to send alert to: {$student->name} - {$e->getMessage()}");
                }
            }
        }

        $this->info("Attendance alerts completed. Sent {$alertsSent} alerts.");
        
        return Command::SUCCESS;
    }
}