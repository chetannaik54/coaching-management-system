<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\NotificationService;
use App\Models\User;
use App\Models\Student;
use App\Models\Assignment;
use App\Models\Fee;
use App\Models\Payment;

class TestNotifications extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'notifications:test {type? : Type of notification to test}';

    /**
     * The console command description.
     */
    protected $description = 'Test notification system with sample data';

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
        $type = $this->argument('type');

        if (!$type) {
            $type = $this->choice('Which notification would you like to test?', [
                'welcome',
                'assignment',
                'payment-reminder',
                'payment-confirmation',
                'attendance-alert',
                'system-announcement',
                'all'
            ]);
        }

        switch ($type) {
            case 'welcome':
                $this->testWelcomeEmail();
                break;
            case 'assignment':
                $this->testAssignmentNotification();
                break;
            case 'payment-reminder':
                $this->testPaymentReminder();
                break;
            case 'payment-confirmation':
                $this->testPaymentConfirmation();
                break;
            case 'attendance-alert':
                $this->testAttendanceAlert();
                break;
            case 'system-announcement':
                $this->testSystemAnnouncement();
                break;
            case 'all':
                $this->testAllNotifications();
                break;
            default:
                $this->error('Invalid notification type');
                return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function testWelcomeEmail()
    {
        $this->info('Testing welcome email...');
        
        $user = User::where('email', 'student@test.com')->first();
        if (!$user) {
            $this->error('Test user not found. Please run PaymentTestSeeder first.');
            return;
        }

        $result = $this->notificationService->sendWelcomeEmail($user, 'test123');
        
        if ($result) {
            $this->info('✓ Welcome email sent successfully');
        } else {
            $this->error('✗ Failed to send welcome email');
        }
    }

    private function testAssignmentNotification()
    {
        $this->info('Testing assignment notification...');
        
        $assignment = Assignment::first();
        if (!$assignment) {
            $this->error('No assignments found. Please create a test assignment first.');
            return;
        }

        $result = $this->notificationService->sendAssignmentNotification($assignment, 'new');
        
        if ($result) {
            $this->info('✓ Assignment notification sent successfully');
        } else {
            $this->error('✗ Failed to send assignment notification');
        }
    }

    private function testPaymentReminder()
    {
        $this->info('Testing payment reminder...');
        
        $fee = Fee::first();
        $student = Student::first();
        
        if (!$fee || !$student) {
            $this->error('Test data not found. Please run PaymentTestSeeder first.');
            return;
        }

        $result = $this->notificationService->sendFeePaymentReminder($fee, $student, 7);
        
        if ($result) {
            $this->info('✓ Payment reminder sent successfully');
        } else {
            $this->error('✗ Failed to send payment reminder');
        }
    }

    private function testPaymentConfirmation()
    {
        $this->info('Testing payment confirmation...');
        
        $payment = Payment::where('status', 'completed')->first();
        if (!$payment) {
            $this->error('No completed payments found. Please complete a test payment first.');
            return;
        }

        $result = $this->notificationService->sendPaymentConfirmation($payment);
        
        if ($result) {
            $this->info('✓ Payment confirmation sent successfully');
        } else {
            $this->error('✗ Failed to send payment confirmation');
        }
    }

    private function testAttendanceAlert()
    {
        $this->info('Testing attendance alert...');
        
        $student = Student::first();
        if (!$student) {
            $this->error('No students found. Please run PaymentTestSeeder first.');
            return;
        }

        $result = $this->notificationService->sendAttendanceAlert($student, 65, 75);
        
        if ($result) {
            $this->info('✓ Attendance alert sent successfully');
        } else {
            $this->error('✗ Failed to send attendance alert');
        }
    }

    private function testSystemAnnouncement()
    {
        $this->info('Testing system announcement...');
        
        $title = 'Test System Announcement';
        $message = 'This is a test announcement to verify the notification system is working correctly. Please ignore this message.';
        
        $result = $this->notificationService->sendSystemAnnouncement($title, $message, 'student');
        
        if ($result) {
            $this->info('✓ System announcement sent successfully');
        } else {
            $this->error('✗ Failed to send system announcement');
        }
    }

    private function testAllNotifications()
    {
        $this->info('Testing all notification types...');
        
        $this->testWelcomeEmail();
        $this->testPaymentReminder();
        $this->testAttendanceAlert();
        $this->testSystemAnnouncement();
        
        // Only test these if data exists
        if (Assignment::exists()) {
            $this->testAssignmentNotification();
        }
        
        if (Payment::where('status', 'completed')->exists()) {
            $this->testPaymentConfirmation();
        }
        
        $this->info('All notification tests completed!');
    }
}