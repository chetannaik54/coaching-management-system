<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Fee;
use App\Models\FeeRecord;
use App\Models\CounsellorTask;
use App\Services\AutomationEngine;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FeeReminderService
{
    protected AutomationEngine $automationEngine;
    protected WhatsAppService $whatsAppService;

    public function __construct(
        AutomationEngine $automationEngine,
        WhatsAppService $whatsAppService
    ) {
        $this->automationEngine = $automationEngine;
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Process daily fee reminders
     */
    public function processDailyFeeReminders(?Carbon $date = null): void
    {
        $date = $date ?? now();
        
        // Process 3-day advance reminders
        $this->processAdvanceReminders($date, 3);
        
        // Process due date reminders
        $this->processDueDateReminders($date);
        
        // Process overdue escalations
        $this->processOverdueEscalations($date, 7);
        $this->processRevenueRiskAlerts($date, 15);

        Log::info('Daily fee reminders processed', [
            'date' => $date->toDateString(),
        ]);
    }

    /**
     * Process advance fee reminders (3 days before due)
     */
    protected function processAdvanceReminders(Carbon $date, int $daysBefore): void
    {
        $targetDate = $date->copy()->addDays($daysBefore);
        
        $fees = Fee::where('due_date', $targetDate->toDateString())
            ->where('status', 'pending')
            ->with('student')
            ->get();

        foreach ($fees as $fee) {
            $this->sendAdvanceReminder($fee, $daysBefore);
        }

        Log::info('Advance fee reminders sent', [
            'count' => $fees->count(),
            'days_before' => $daysBefore,
            'target_date' => $targetDate->toDateString(),
        ]);
    }

    /**
     * Process due date reminders
     */
    protected function processDueDateReminders(Carbon $date): void
    {
        $fees = Fee::whereDate('due_date', $date)
            ->where('status', 'pending')
            ->with('student')
            ->get();

        foreach ($fees as $fee) {
            $this->sendDueDateReminder($fee);
        }

        Log::info('Due date reminders sent', [
            'count' => $fees->count(),
            'date' => $date->toDateString(),
        ]);
    }

    /**
     * Process overdue escalations
     */
    protected function processOverdueEscalations(Carbon $date, int $daysOverdue): void
    {
        $overdueDate = $date->copy()->subDays($daysOverdue);
        
        $fees = Fee::whereDate('due_date', $overdueDate)
            ->where('status', 'pending')
            ->with('student')
            ->get();

        foreach ($fees as $fee) {
            $this->sendOverdueEscalation($fee, $daysOverdue);
            $this->createOverdueTask($fee, $daysOverdue);
        }

        Log::info('Overdue escalations processed', [
            'count' => $fees->count(),
            'days_overdue' => $daysOverdue,
            'overdue_date' => $overdueDate->toDateString(),
        ]);
    }

    /**
     * Process revenue risk alerts (15+ days overdue)
     */
    protected function processRevenueRiskAlerts(Carbon $date, int $daysOverdue): void
    {
        $overdueDate = $date->copy()->subDays($daysOverdue);
        
        $fees = Fee::whereDate('due_date', $overdueDate)
            ->where('status', 'pending')
            ->with('student')
            ->get();

        foreach ($fees as $fee) {
            $this->createRevenueRiskAlert($fee, $daysOverdue);
        }

        Log::info('Revenue risk alerts created', [
            'count' => $fees->count(),
            'days_overdue' => $daysOverdue,
        ]);
    }

    /**
     * Send advance fee reminder
     */
    protected function sendAdvanceReminder(Fee $fee, int $daysBefore): bool
    {
        $student = $fee->student;
        $paymentLink = $this->generatePaymentLink($fee);
        
        $message = "Hi {$student->name}! 💰 Friendly reminder: Your fee of ₹{$fee->amount} for {$fee->description} is due in {$daysBefore} days ({$fee->due_date->format('d M Y')}). Pay now to avoid late charges: {$paymentLink}";

        $success = false;
        
        // Send to student
        if ($student->phone) {
            $success = $this->whatsAppService->sendText($student->phone, $message);
        }

        // Also send to parent if available
        $parentPhone = $student->parent_phone ?? $student->emergency_contact;
        if ($parentPhone) {
            $parentMessage = "Dear Parent, {$student->name}'s fee of ₹{$fee->amount} is due in {$daysBefore} days ({$fee->due_date->format('d M Y')}). Please ensure timely payment: {$paymentLink}";
            $this->whatsAppService->sendText($parentPhone, $parentMessage);
        }

        // Fire automation trigger
        $feeData = $this->buildFeeContext($fee, $daysBefore, 0);
        $this->automationEngine->fireTrigger('fee', $feeData);

        return $success;
    }

    /**
     * Send due date reminder
     */
    protected function sendDueDateReminder(Fee $fee): bool
    {
        $student = $fee->student;
        $paymentLink = $this->generatePaymentLink($fee);
        
        $message = "⏰ URGENT: {$student->name}, your fee of ₹{$fee->amount} for {$fee->description} is due TODAY ({$fee->due_date->format('d M Y')}). Please pay immediately to avoid late charges: {$paymentLink}";

        $success = false;
        
        // Send to student
        if ($student->phone) {
            $success = $this->whatsAppService->sendText($student->phone, $message);
        }

        // Fire automation trigger
        $feeData = $this->buildFeeContext($fee, 0, 0);
        $this->automationEngine->fireTrigger('fee', $feeData);

        return $success;
    }

    /**
     * Send overdue escalation
     */
    protected function sendOverdueEscalation(Fee $fee, int $daysOverdue): bool
    {
        $student = $fee->student;
        $parentPhone = $student->parent_phone ?? $student->emergency_contact;
        
        if (!$parentPhone) {
            Log::warning('No parent phone for overdue escalation', [
                'student_id' => $student->id,
                'fee_id' => $fee->id,
            ]);
            return false;
        }

        $paymentLink = $this->generatePaymentLink($fee);
        $message = "🚨 OVERDUE NOTICE: Dear Parent, {$student->name}'s fee of ₹{$fee->amount} is {$daysOverdue} days overdue. Late charges may apply. Please make payment immediately: {$paymentLink} Contact us for assistance: [Institute Phone]";

        $success = $this->whatsAppService->sendText($parentPhone, $message);

        // Fire automation trigger
        $feeData = $this->buildFeeContext($fee, 0, $daysOverdue);
        $this->automationEngine->fireTrigger('fee', $feeData);

        return $success;
    }

    /**
     * Create counsellor task for overdue fee
     */
    protected function createOverdueTask(Fee $fee, int $daysOverdue): CounsellorTask
    {
        return CounsellorTask::create([
            'student_id' => $fee->student_id,
            'task_type' => 'fee_overdue',
            'priority' => $daysOverdue >= 15 ? 'urgent' : 'high',
            'title' => "Follow up on overdue fee - {$fee->student->name}",
            'description' => "Fee of ₹{$fee->amount} for {$fee->description} is {$daysOverdue} days overdue. Contact student/parent for payment. Check if there are financial difficulties and offer payment plan if needed.",
            'assigned_to' => $this->getAssignedCounsellor($fee->student),
            'due_date' => now()->addDays(2),
            'auto_created' => true,
        ]);
    }

    /**
     * Create revenue risk alert for owner
     */
    protected function createRevenueRiskAlert(Fee $fee, int $daysOverdue): void
    {
        // This would integrate with the existing alert system
        // For now, we'll log it and fire automation trigger
        
        Log::warning('Revenue risk alert', [
            'student_id' => $fee->student_id,
            'student_name' => $fee->student->name,
            'fee_amount' => $fee->amount,
            'days_overdue' => $daysOverdue,
            'fee_description' => $fee->description,
        ]);

        // Fire automation trigger for owner alert
        $feeData = $this->buildFeeContext($fee, 0, $daysOverdue);
        $this->automationEngine->fireTrigger('fee', $feeData);
    }

    /**
     * Build fee context for automation
     */
    protected function buildFeeContext(Fee $fee, int $daysUntilDue, int $daysOverdue): array
    {
        $student = $fee->student;
        
        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'phone' => $student->phone,
                'parent_phone' => $student->parent_phone ?? $student->emergency_contact,
                'branch_id' => $student->branch_id,
            ],
            'fee' => [
                'id' => $fee->id,
                'amount' => $fee->amount,
                'description' => $fee->description,
                'due_date' => $fee->due_date->format('d M Y'),
                'status' => $fee->status,
            ],
            'payment_link' => $this->generatePaymentLink($fee),
            // Trigger conditions
            'days_until_due' => $daysUntilDue,
            'days_overdue' => $daysOverdue,
            'status' => $fee->status,
            'branch_id' => $student->branch_id,
        ];
    }

    /**
     * Generate secure payment link for fee
     */
    protected function generatePaymentLink(Fee $fee): string
    {
        // This would integrate with your payment gateway
        // For now, return a placeholder link
        return route('student.payments.create', ['fee' => $fee->id]);
    }

    /**
     * Get assigned counsellor for student
     */
    protected function getAssignedCounsellor(Student $student): ?int
    {
        // Logic to assign counsellor based on batch, branch, or workload
        return null;
    }

    /**
     * Process fee payment and stop reminders
     */
    public function processFeePayment(Fee $fee): void
    {
        if ($fee->status === 'paid') {
            // Cancel any pending reminder tasks
            CounsellorTask::where('student_id', $fee->student_id)
                ->where('task_type', 'fee_overdue')
                ->whereIn('status', ['pending', 'in_progress'])
                ->update(['status' => 'completed', 'notes' => 'Fee paid - task auto-completed']);

            Log::info('Fee payment processed, reminders stopped', [
                'fee_id' => $fee->id,
                'student_id' => $fee->student_id,
                'amount' => $fee->amount,
            ]);
        }
    }

    /**
     * Get fee reminder statistics
     */
    public function getFeeReminderStats(int $days = 7): array
    {
        $startDate = now()->subDays($days);

        return [
            'reminders_sent' => $this->getRemindersCount($startDate),
            'overdue_fees' => Fee::where('due_date', '<', now())
                ->where('status', 'pending')
                ->count(),
            'overdue_amount' => Fee::where('due_date', '<', now())
                ->where('status', 'pending')
                ->sum('amount'),
            'collection_rate' => $this->getCollectionRate($days),
            'tasks_created' => CounsellorTask::where('created_at', '>=', $startDate)
                ->where('task_type', 'fee_overdue')
                ->where('auto_created', true)
                ->count(),
        ];
    }

    /**
     * Get reminders count (estimated from automation logs)
     */
    protected function getRemindersCount(Carbon $startDate): int
    {
        // This would be tracked in automation logs
        // For now, estimate based on fee activity
        return Fee::where('updated_at', '>=', $startDate)->count();
    }

    /**
     * Get fee collection rate
     */
    protected function getCollectionRate(int $days): float
    {
        $startDate = now()->subDays($days);
        
        $totalFees = Fee::where('created_at', '>=', $startDate)->count();
        
        if ($totalFees === 0) {
            return 100.0;
        }
        
        $paidFees = Fee::where('created_at', '>=', $startDate)
            ->where('status', 'paid')
            ->count();

        return round(($paidFees / $totalFees) * 100, 2);
    }

    /**
     * Send bulk fee reminders for a specific batch
     */
    public function sendBulkReminders(int $batchId, string $message): int
    {
        $students = Student::where('batch_id', $batchId)
            ->whereHas('fees', function ($query) {
                $query->where('status', 'pending');
            })
            ->get();

        $sent = 0;
        
        foreach ($students as $student) {
            if ($student->phone) {
                $personalizedMessage = str_replace('{name}', $student->name, $message);
                if ($this->whatsAppService->sendText($student->phone, $personalizedMessage)) {
                    $sent++;
                }
            }
        }

        Log::info('Bulk fee reminders sent', [
            'batch_id' => $batchId,
            'total_students' => $students->count(),
            'messages_sent' => $sent,
        ]);

        return $sent;
    }
}