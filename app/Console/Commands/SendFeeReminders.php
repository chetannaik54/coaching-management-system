<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Fee;
use App\Models\Student;
use App\Models\Payment;
use App\Services\NotificationService;
use Carbon\Carbon;

class SendFeeReminders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'notifications:fee-reminders {--days=7 : Days before due date to send reminder}';

    /**
     * The console command description.
     */
    protected $description = 'Send fee payment reminders to students';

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
        $days = $this->option('days');
        $this->info("Sending fee payment reminders for fees due in {$days} days...");

        // Get all active fees
        $fees = Fee::where('status', 'active')->get();
        $remindersSent = 0;

        foreach ($fees as $fee) {
            // Get students who need to pay this fee
            if ($fee->applicable_to === 'batch' && $fee->batch) {
                $students = $fee->batch->activeStudents;
            } else {
                $students = Student::where('branch_id', $fee->branch_id)->where('status', 'active')->get();
            }

            foreach ($students as $student) {
                // Check if student has outstanding payment for this fee
                $totalPaid = Payment::where('fee_id', $fee->id)
                    ->where('student_id', $student->id)
                    ->where('status', 'completed')
                    ->sum('paid_amount');

                if ($totalPaid < $fee->amount) {
                    try {
                        $this->notificationService->sendFeePaymentReminder($fee, $student, $days);
                        $remindersSent++;
                        $this->line("✓ Reminder sent to: {$student->name} for {$fee->name}");
                    } catch (\Exception $e) {
                        $this->error("✗ Failed to send reminder to: {$student->name} - {$e->getMessage()}");
                    }
                }
            }
        }

        $this->info("Fee payment reminders completed. Sent {$remindersSent} reminders.");
        
        return Command::SUCCESS;
    }
}