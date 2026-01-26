<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Attendance;
use App\Models\CounsellorTask;
use App\Services\AutomationEngine;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AttendanceAutomationService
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
     * Process attendance record and trigger automations
     */
    public function processAttendanceRecord(Attendance $attendance): void
    {
        $student = $attendance->student;
        
        if (!$student) {
            Log::warning('Attendance record has no associated student', [
                'attendance_id' => $attendance->id
            ]);
            return;
        }

        // Only process absent records for automation
        if ($attendance->status !== 'absent') {
            return;
        }

        $attendanceData = $this->buildAttendanceContext($attendance, $student);
        
        // Fire automation trigger
        $this->automationEngine->fireTrigger('attendance', $attendanceData);
        
        Log::info('Attendance automation triggered', [
            'student_id' => $student->id,
            'attendance_id' => $attendance->id,
            'status' => $attendance->status,
        ]);
    }

    /**
     * Build context data for attendance automation
     */
    protected function buildAttendanceContext(Attendance $attendance, Student $student): array
    {
        $consecutiveAbsences = $this->getConsecutiveAbsences($student);
        $absencesInWeek = $this->getAbsencesInWeek($student);
        $attendancePercentage = $this->getAttendancePercentage($student);

        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'phone' => $student->phone,
                'parent_phone' => $student->parent_phone ?? $student->emergency_contact,
                'batch_id' => $student->batch_id,
                'branch_id' => $student->branch_id,
            ],
            'attendance' => [
                'id' => $attendance->id,
                'date' => $attendance->date->toDateString(),
                'status' => $attendance->status,
            ],
            'class' => [
                'subject' => $attendance->batch->subject ?? 'Class',
                'date' => $attendance->date->format('d M Y'),
                'time' => $attendance->batch->start_time ?? '10:00 AM',
            ],
            'metrics' => [
                'consecutive_absences' => $consecutiveAbsences,
                'absences_in_week' => $absencesInWeek,
                'attendance_percentage' => $attendancePercentage,
            ],
            // Trigger conditions
            'status' => $attendance->status,
            'consecutive_absences' => $consecutiveAbsences,
            'absences_in_week' => $absencesInWeek,
            'attendance_percentage' => $attendancePercentage,
            'branch_id' => $student->branch_id,
        ];
    }

    /**
     * Get consecutive absences count
     */
    protected function getConsecutiveAbsences(Student $student): int
    {
        $recentAttendance = Attendance::where('student_id', $student->id)
            ->orderBy('date', 'desc')
            ->limit(10)
            ->get();

        $consecutiveCount = 0;
        
        foreach ($recentAttendance as $record) {
            if ($record->status === 'absent') {
                $consecutiveCount++;
            } else {
                break; // Stop counting when we hit a present record
            }
        }

        return $consecutiveCount;
    }

    /**
     * Get absences in the last 7 days
     */
    protected function getAbsencesInWeek(Student $student): int
    {
        return Attendance::where('student_id', $student->id)
            ->where('date', '>=', now()->subDays(7))
            ->where('status', 'absent')
            ->count();
    }

    /**
     * Get overall attendance percentage (last 30 days)
     */
    protected function getAttendancePercentage(Student $student): float
    {
        $thirtyDaysAgo = now()->subDays(30);
        
        $totalClasses = Attendance::where('student_id', $student->id)
            ->where('date', '>=', $thirtyDaysAgo)
            ->count();

        if ($totalClasses === 0) {
            return 100.0; // No data means 100% by default
        }

        $presentClasses = Attendance::where('student_id', $student->id)
            ->where('date', '>=', $thirtyDaysAgo)
            ->where('status', 'present')
            ->count();

        return round(($presentClasses / $totalClasses) * 100, 2);
    }

    /**
     * Send single class miss alert
     */
    public function sendSingleClassMissAlert(Student $student, Attendance $attendance): bool
    {
        $messages = [];

        // Message to student
        if ($student->phone) {
            $studentMessage = $this->buildSingleClassMissMessage($student, $attendance, 'student');
            $messages[] = $this->whatsAppService->sendText($student->phone, $studentMessage);
        }

        // Message to parent
        $parentPhone = $student->parent_phone ?? $student->emergency_contact;
        if ($parentPhone) {
            $parentMessage = $this->buildSingleClassMissMessage($student, $attendance, 'parent');
            $messages[] = $this->whatsAppService->sendText($parentPhone, $parentMessage);
        }

        return !empty($messages) && !in_array(false, $messages);
    }

    /**
     * Build single class miss message
     */
    protected function buildSingleClassMissMessage(Student $student, Attendance $attendance, string $recipient): string
    {
        $batchName = $attendance->batch->name ?? 'your class';
        $date = $attendance->date->format('d M Y');
        
        if ($recipient === 'student') {
            return "Hi {$student->name}, you missed {$batchName} on {$date}. Please check with your teacher for today's notes and assignments. Regular attendance is important for your success! 📚";
        } else {
            return "Dear Parent, {$student->name} was absent from {$batchName} on {$date}. Please ensure regular attendance for better academic progress. Contact us if there are any concerns. 📞";
        }
    }

    /**
     * Create counsellor task for consecutive absences
     */
    public function createConsecutiveAbsenceTask(Student $student, int $consecutiveCount): CounsellorTask
    {
        return CounsellorTask::create([
            'student_id' => $student->id,
            'task_type' => 'attendance_followup',
            'priority' => $consecutiveCount >= 3 ? 'urgent' : 'high',
            'title' => "Follow up on consecutive absences - {$student->name}",
            'description' => "Student has missed {$consecutiveCount} consecutive classes. Please contact student/parent to understand the issue and provide support. Check if there are any academic or personal challenges.",
            'assigned_to' => $this->getAssignedCounsellor($student),
            'due_date' => now()->addDay(),
            'auto_created' => true,
        ]);
    }

    /**
     * Send chronic absenteeism alert
     */
    public function sendChronicAbsenteeismAlert(Student $student, int $weeklyAbsences): bool
    {
        $parentPhone = $student->parent_phone ?? $student->emergency_contact;
        
        if (!$parentPhone) {
            Log::warning('No parent phone for chronic absenteeism alert', [
                'student_id' => $student->id
            ]);
            return false;
        }

        $message = "🚨 URGENT: {$student->name} has missed {$weeklyAbsences} classes this week. This is affecting their academic progress. Please contact the institute immediately to discuss this matter. We're here to help! 📞";

        return $this->whatsAppService->sendText($parentPhone, $message);
    }

    /**
     * Get assigned counsellor for student
     */
    protected function getAssignedCounsellor(Student $student): ?int
    {
        // Logic to assign counsellor based on batch, branch, or workload
        // For now, return null to assign to default counsellor
        return null;
    }

    /**
     * Process daily attendance summary
     */
    public function processDailyAttendanceSummary(?Carbon $date = null): void
    {
        $date = $date ?? now();
        
        // Get all students with attendance issues today
        $absentStudents = Attendance::whereDate('date', $date)
            ->where('status', 'absent')
            ->with('student')
            ->get();

        foreach ($absentStudents as $attendance) {
            $this->processAttendanceRecord($attendance);
        }

        Log::info('Daily attendance automation processed', [
            'date' => $date->toDateString(),
            'absent_students' => $absentStudents->count(),
        ]);
    }

    /**
     * Get attendance automation statistics
     */
    public function getAttendanceStats(int $days = 7): array
    {
        $startDate = now()->subDays($days);

        return [
            'total_absences' => Attendance::where('created_at', '>=', $startDate)
                ->where('status', 'absent')
                ->count(),
            'tasks_created' => CounsellorTask::where('created_at', '>=', $startDate)
                ->where('task_type', 'attendance_followup')
                ->where('auto_created', true)
                ->count(),
            'chronic_cases' => $this->getChronicAbsenteeismCases(),
            'avg_attendance' => $this->getAverageAttendance($days),
        ];
    }

    /**
     * Get chronic absenteeism cases (3+ absences in a week)
     */
    protected function getChronicAbsenteeismCases(): int
    {
        $weekAgo = now()->subWeek();
        
        return Student::whereHas('attendances', function ($query) use ($weekAgo) {
            $query->where('date', '>=', $weekAgo)
                  ->where('status', 'absent');
        }, '>=', 3)->count();
    }

    /**
     * Get average attendance percentage
     */
    protected function getAverageAttendance(int $days): float
    {
        $startDate = now()->subDays($days);
        
        $totalRecords = Attendance::where('date', '>=', $startDate)->count();
        
        if ($totalRecords === 0) {
            return 100.0;
        }
        
        $presentRecords = Attendance::where('date', '>=', $startDate)
            ->where('status', 'present')
            ->count();

        return round(($presentRecords / $totalRecords) * 100, 2);
    }
}