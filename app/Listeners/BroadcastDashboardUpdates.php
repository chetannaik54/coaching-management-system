<?php

namespace App\Listeners;

use App\Events\AttendanceMarked;
use App\Events\StudentEnrolled;
use App\Events\FeePaymentReceived;
use App\Events\LeadStatusChanged;
use App\Services\RealTimeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class BroadcastDashboardUpdates implements ShouldQueue
{
    use InteractsWithQueue;

    protected $realTimeService;

    /**
     * Create the event listener.
     */
    public function __construct(RealTimeService $realTimeService)
    {
        $this->realTimeService = $realTimeService;
    }

    /**
     * Handle attendance marked events.
     */
    public function handleAttendanceMarked(AttendanceMarked $event)
    {
        $branchId = $event->batch->branch_id;
        
        // Broadcast attendance update
        $this->realTimeService->broadcastAttendanceUpdate($branchId);
        
        // Broadcast to teacher
        $this->realTimeService->broadcastTeacherUpdate(
            $event->batch->teacher_id,
            'attendance_marked',
            [
                'batch_id' => $event->batch->id,
                'batch_name' => $event->batch->name,
                'student_name' => $event->attendance->student->name,
                'status' => $event->attendance->status,
            ]
        );
    }

    /**
     * Handle student enrolled events.
     */
    public function handleStudentEnrolled(StudentEnrolled $event)
    {
        $branchId = $event->student->branch_id;
        
        // Broadcast enrollment update
        $this->realTimeService->broadcastEnrollmentUpdate($branchId);
        
        // Broadcast to teacher
        $this->realTimeService->broadcastTeacherUpdate(
            $event->batch->teacher_id,
            'student_enrolled',
            [
                'student_name' => $event->student->name,
                'batch_name' => $event->batch->name,
                'enrolled_at' => $event->enrollment->enrolled_at,
            ]
        );
    }

    /**
     * Handle fee payment received events.
     */
    public function handleFeePaymentReceived(FeePaymentReceived $event)
    {
        $branchId = $event->student->branch_id;
        
        // Broadcast fee collection update
        $this->realTimeService->broadcastFeeUpdate($branchId);
        
        // Broadcast to student
        $this->realTimeService->broadcastStudentUpdate(
            $event->student->id,
            'payment_received',
            [
                'amount' => $event->feeRecord->amount_paid,
                'payment_date' => $event->feeRecord->payment_date,
                'receipt_number' => $event->feeRecord->receipt_number,
            ]
        );
    }

    /**
     * Handle lead status changed events.
     */
    public function handleLeadStatusChanged(LeadStatusChanged $event)
    {
        $branchId = $event->lead->branch_id;
        
        // Broadcast lead statistics update
        $this->realTimeService->broadcastLeadUpdate($branchId);
    }

    /**
     * Register the listeners for the subscriber.
     */
    public function subscribe($events)
    {
        $events->listen(
            AttendanceMarked::class,
            [BroadcastDashboardUpdates::class, 'handleAttendanceMarked']
        );

        $events->listen(
            StudentEnrolled::class,
            [BroadcastDashboardUpdates::class, 'handleStudentEnrolled']
        );

        $events->listen(
            FeePaymentReceived::class,
            [BroadcastDashboardUpdates::class, 'handleFeePaymentReceived']
        );

        $events->listen(
            LeadStatusChanged::class,
            [BroadcastDashboardUpdates::class, 'handleLeadStatusChanged']
        );
    }
}