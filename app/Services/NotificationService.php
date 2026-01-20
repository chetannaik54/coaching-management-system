<?php

namespace App\Services;

use App\Models\User;
use App\Models\Student;
use App\Models\Assignment;
use App\Models\Fee;
use App\Models\Payment;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

class NotificationService
{
    /**
     * Send welcome email to new user
     */
    public function sendWelcomeEmail(User $user, string $password = null)
    {
        try {
            Mail::send('emails.welcome', [
                'user' => $user,
                'password' => $password,
                'loginUrl' => route('login')
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                        ->subject('Welcome to ' . config('app.name'));
            });

            Log::info('Welcome email sent', ['user_id' => $user->id, 'email' => $user->email]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send welcome email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send assignment notification to students
     */
    public function sendAssignmentNotification(Assignment $assignment, $type = 'new')
    {
        try {
            $students = $assignment->batch->activeStudents;
            
            foreach ($students as $student) {
                $user = $student->user;
                if (!$user) continue;

                Mail::send('emails.assignment-notification', [
                    'student' => $student,
                    'assignment' => $assignment,
                    'type' => $type,
                    'assignmentUrl' => route('student.assignments.show', $assignment)
                ], function ($message) use ($user, $assignment, $type) {
                    $subject = $this->getAssignmentSubject($assignment, $type);
                    $message->to($user->email, $user->name)->subject($subject);
                });
            }

            Log::info('Assignment notifications sent', [
                'assignment_id' => $assignment->id,
                'type' => $type,
                'student_count' => $students->count()
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send assignment notifications', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send assignment due reminder
     */
    public function sendAssignmentDueReminder(Assignment $assignment, $hoursUntilDue = 24)
    {
        try {
            // Get students who haven't submitted yet
            $students = $assignment->batch->activeStudents()
                ->whereDoesntHave('assignmentSubmissions', function ($query) use ($assignment) {
                    $query->where('assignment_id', $assignment->id);
                })->get();

            foreach ($students as $student) {
                $user = $student->user;
                if (!$user) continue;

                Mail::send('emails.assignment-reminder', [
                    'student' => $student,
                    'assignment' => $assignment,
                    'hoursUntilDue' => $hoursUntilDue,
                    'assignmentUrl' => route('student.assignments.show', $assignment)
                ], function ($message) use ($user, $assignment, $hoursUntilDue) {
                    $subject = "Reminder: Assignment '{$assignment->title}' due in {$hoursUntilDue} hours";
                    $message->to($user->email, $user->name)->subject($subject);
                });
            }

            Log::info('Assignment due reminders sent', [
                'assignment_id' => $assignment->id,
                'hours_until_due' => $hoursUntilDue,
                'student_count' => $students->count()
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send assignment due reminders', [
                'assignment_id' => $assignment->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send assignment graded notification
     */
    public function sendAssignmentGradedNotification($submission)
    {
        try {
            $student = $submission->student;
            $user = $student->user;
            
            if (!$user) return false;

            Mail::send('emails.assignment-graded', [
                'student' => $student,
                'submission' => $submission,
                'assignment' => $submission->assignment,
                'submissionUrl' => route('student.assignment-submissions.show', $submission)
            ], function ($message) use ($user, $submission) {
                $subject = "Assignment Graded: {$submission->assignment->title}";
                $message->to($user->email, $user->name)->subject($subject);
            });

            Log::info('Assignment graded notification sent', [
                'submission_id' => $submission->id,
                'student_id' => $student->id
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send assignment graded notification', [
                'submission_id' => $submission->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send fee payment reminder
     */
    public function sendFeePaymentReminder(Fee $fee, Student $student, $daysUntilDue = 7)
    {
        try {
            $user = $student->user;
            if (!$user) return false;

            // Check if fee is already paid
            $totalPaid = Payment::where('fee_id', $fee->id)
                ->where('student_id', $student->id)
                ->where('status', 'completed')
                ->sum('paid_amount');

            if ($totalPaid >= $fee->amount) {
                return false; // Already paid
            }

            $remainingAmount = $fee->amount - $totalPaid;

            Mail::send('emails.fee-payment-reminder', [
                'student' => $student,
                'fee' => $fee,
                'remainingAmount' => $remainingAmount,
                'daysUntilDue' => $daysUntilDue,
                'paymentUrl' => route('student.payments.create', $fee)
            ], function ($message) use ($user, $fee, $daysUntilDue) {
                $subject = "Payment Reminder: {$fee->name} due in {$daysUntilDue} days";
                $message->to($user->email, $user->name)->subject($subject);
            });

            Log::info('Fee payment reminder sent', [
                'fee_id' => $fee->id,
                'student_id' => $student->id,
                'days_until_due' => $daysUntilDue
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send fee payment reminder', [
                'fee_id' => $fee->id,
                'student_id' => $student->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send payment confirmation
     */
    public function sendPaymentConfirmation(Payment $payment)
    {
        try {
            $student = $payment->student;
            $user = $student->user;
            
            if (!$user) return false;

            Mail::send('emails.payment-confirmation', [
                'student' => $student,
                'payment' => $payment,
                'fee' => $payment->fee,
                'receiptUrl' => route('student.payments.receipt', $payment)
            ], function ($message) use ($user, $payment) {
                $subject = "Payment Confirmation: {$payment->fee->name}";
                $message->to($user->email, $user->name)->subject($subject);
            });

            Log::info('Payment confirmation sent', [
                'payment_id' => $payment->id,
                'student_id' => $student->id
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send payment confirmation', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send attendance alert for low attendance
     */
    public function sendAttendanceAlert(Student $student, $attendancePercentage, $threshold = 75)
    {
        try {
            $user = $student->user;
            if (!$user) return false;

            Mail::send('emails.attendance-alert', [
                'student' => $student,
                'attendancePercentage' => $attendancePercentage,
                'threshold' => $threshold,
                'dashboardUrl' => route('student.dashboard')
            ], function ($message) use ($user, $attendancePercentage) {
                $subject = "Attendance Alert: Your attendance is {$attendancePercentage}%";
                $message->to($user->email, $user->name)->subject($subject);
            });

            // Also send to guardian if available
            if ($student->guardian_email) {
                Mail::send('emails.attendance-alert-guardian', [
                    'student' => $student,
                    'attendancePercentage' => $attendancePercentage,
                    'threshold' => $threshold
                ], function ($message) use ($student, $attendancePercentage) {
                    $subject = "Attendance Alert: {$student->name}'s attendance is {$attendancePercentage}%";
                    $message->to($student->guardian_email, $student->guardian_name)->subject($subject);
                });
            }

            Log::info('Attendance alert sent', [
                'student_id' => $student->id,
                'attendance_percentage' => $attendancePercentage
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send attendance alert', [
                'student_id' => $student->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send system announcement to all users
     */
    public function sendSystemAnnouncement($title, $message, $userType = 'all')
    {
        try {
            $query = User::query();
            
            if ($userType !== 'all') {
                $query->whereHas('roles', function ($q) use ($userType) {
                    $q->where('name', $userType);
                });
            }

            $users = $query->get();

            foreach ($users as $user) {
                Mail::send('emails.system-announcement', [
                    'user' => $user,
                    'title' => $title,
                    'message' => $message,
                    'dashboardUrl' => $this->getDashboardUrl($user)
                ], function ($mail) use ($user, $title) {
                    $mail->to($user->email, $user->name)->subject($title);
                });
            }

            Log::info('System announcement sent', [
                'title' => $title,
                'user_type' => $userType,
                'user_count' => $users->count()
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send system announcement', [
                'title' => $title,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Queue notification for later sending
     */
    public function queueNotification($method, $parameters, $delay = null)
    {
        try {
            $job = new \App\Jobs\SendNotificationJob($method, $parameters);
            
            if ($delay) {
                Queue::later($delay, $job);
            } else {
                Queue::push($job);
            }

            Log::info('Notification queued', [
                'method' => $method,
                'delay' => $delay
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to queue notification', [
                'method' => $method,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get assignment notification subject
     */
    private function getAssignmentSubject(Assignment $assignment, $type)
    {
        switch ($type) {
            case 'new':
                return "New Assignment: {$assignment->title}";
            case 'updated':
                return "Assignment Updated: {$assignment->title}";
            case 'due_soon':
                return "Assignment Due Soon: {$assignment->title}";
            default:
                return "Assignment Notification: {$assignment->title}";
        }
    }

    /**
     * Get dashboard URL based on user role
     */
    private function getDashboardUrl(User $user)
    {
        if ($user->hasRole('student')) {
            return route('student.dashboard');
        } elseif ($user->hasRole('teacher')) {
            return route('teacher.dashboard');
        } elseif ($user->hasRole('admin')) {
            return route('admin.dashboard');
        } elseif ($user->hasRole('owner')) {
            return route('owner.dashboard');
        }
        
        return route('dashboard');
    }
}