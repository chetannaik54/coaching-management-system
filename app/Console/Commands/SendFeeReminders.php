<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\FeeService;
use App\Models\Student;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendFeeReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fees:send-reminders 
                            {--type=due_soon : Type of reminders (due_soon, overdue, all)}
                            {--days-ahead=7 : Days ahead to check for due payments}
                            {--dry-run : Show what reminders would be sent without sending}
                            {--branch= : Send reminders for specific branch only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send fee payment reminders to students';

    protected $feeService;

    /**
     * Create a new command instance.
     */
    public function __construct(FeeService $feeService)
    {
        parent::__construct();
        $this->feeService = $feeService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting fee reminder process...');

        $type = $this->option('type');
        $daysAhead = (int) $this->option('days-ahead');
        $dryRun = $this->option('dry-run');
        $branchId = $this->option('branch');

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No reminders will be sent');
        }

        try {
            $options = [
                'type' => $type,
                'days_ahead' => $daysAhead,
            ];

            $reminderData = $this->feeService->generateFeeReminders($options);
            
            if ($branchId) {
                // Filter reminders by branch
                $reminderData['reminders'] = $reminderData['reminders']->filter(function ($reminder) use ($branchId) {
                    $student = Student::find($reminder['student_id']);
                    return $student && $student->branch_id == $branchId;
                });
                $reminderData['count'] = $reminderData['reminders']->count();
            }

            $this->displayReminderSummary($reminderData);

            if (!$dryRun && $reminderData['count'] > 0) {
                $this->sendReminders($reminderData['reminders']);
            }

            $this->info('Fee reminder process completed successfully!');

        } catch (\Exception $e) {
            $this->error('Fee reminder process failed: ' . $e->getMessage());
            Log::error('Fee reminder command failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }

        return 0;
    }

    /**
     * Display reminder summary
     */
    protected function displayReminderSummary($reminderData)
    {
        $this->info("\nFee Reminder Summary:");
        $this->table(
            ['Metric', 'Value'],
            [
                ['Reminder Type', $reminderData['type']],
                ['Total Reminders', $reminderData['count']],
                ['Generated At', $reminderData['generated_at']->format('d M Y H:i:s')],
            ]
        );

        if ($reminderData['count'] > 0) {
            $this->info("\nReminder Details:");
            $this->table(
                ['Student', 'Fee', 'Amount Due', 'Due Date', 'Status', 'Days Overdue'],
                $reminderData['reminders']->map(function ($reminder) {
                    return [
                        $reminder['student_name'],
                        $reminder['fee_name'],
                        '₹' . number_format($reminder['amount_due'], 2),
                        $reminder['due_date']->format('d M Y'),
                        ucfirst($reminder['status']),
                        $reminder['days_overdue'] > 0 ? $reminder['days_overdue'] . ' days' : '-'
                    ];
                })->toArray()
            );
        } else {
            $this->info("\nNo reminders to send at this time.");
        }
    }

    /**
     * Send reminders to students
     */
    protected function sendReminders($reminders)
    {
        $this->info("\nSending reminders...");
        
        $sent = 0;
        $failed = 0;
        $progressBar = $this->output->createProgressBar($reminders->count());

        foreach ($reminders as $reminder) {
            try {
                // In a real implementation, you would send SMS/WhatsApp/Email here
                // For now, we'll just log the reminder
                Log::info('Fee reminder sent', [
                    'student_id' => $reminder['student_id'],
                    'student_name' => $reminder['student_name'],
                    'fee_name' => $reminder['fee_name'],
                    'amount_due' => $reminder['amount_due'],
                    'message' => $reminder['reminder_message']
                ]);

                // TODO: Implement actual notification sending
                // Example:
                // $student = Student::find($reminder['student_id']);
                // $student->notify(new FeeReminderNotification($reminder));

                $sent++;
                
            } catch (\Exception $e) {
                Log::error('Failed to send fee reminder', [
                    'student_id' => $reminder['student_id'],
                    'error' => $e->getMessage()
                ]);
                $failed++;
            }

            $progressBar->advance();
        }

        $progressBar->finish();

        $this->info("\n\nReminder Sending Results:");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Successfully sent', $sent],
                ['Failed to send', $failed],
                ['Total processed', $sent + $failed],
            ]
        );

        Log::info('Fee reminders batch completed', [
            'sent' => $sent,
            'failed' => $failed,
            'total' => $sent + $failed
        ]);
    }
}