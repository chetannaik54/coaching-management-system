<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use App\Models\Batch;
use App\Models\CounsellorTask;
use App\Models\StudentRiskScore;
use App\Services\WhatsAppService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class TeacherAlertService
{
    protected WhatsAppService $whatsAppService;
    protected NotificationService $notificationService;
    protected RiskCalculationService $riskCalculationService;

    public function __construct(
        WhatsAppService $whatsAppService,
        NotificationService $notificationService,
        RiskCalculationService $riskCalculationService
    ) {
        $this->whatsAppService = $whatsAppService;
        $this->notificationService = $notificationService;
        $this->riskCalculationService = $riskCalculationService;
    }

    /**
     * Process student risk detection for all teachers
     */
    public function processStudentRiskDetection(): void
    {
        $atRiskStudents = $this->getAtRiskStudents();
        
        foreach ($atRiskStudents as $student) {
            $this->processStudentRisk($student);
        }

        Log::info('Student risk detection processed', [
            'students_processed' => $atRiskStudents->count(),
        ]);
    }

    /**
     * Get students who are at risk
     */
    protected function getAtRiskStudents(): Collection
    {
        return Student::whereHas('riskScore', function ($query) {
            $query->where('overall_risk', '>=', 0.7); // 70% risk threshold
        })
        ->with(['riskScore', 'batches.teacher', 'user'])
        ->get();
    }

    /**
     * Process risk for a specific student
     */
    protected function processStudentRisk(Student $student): void
    {
        $riskScore = $student->riskScore;
        
        // Get the primary batch (first enrolled batch)
        $primaryBatch = $student->batches()->first();
        $teacher = $primaryBatch?->teacher;
        
        if (!$teacher || !$riskScore) {
            return;
        }

        // Check if we already have a recent task for this student
        $existingTask = CounsellorTask::where('student_id', $student->id)
            ->where('task_type', 'performance_drop')
            ->where('created_at', '>=', now()->subDays(7))
            ->first();

        if ($existingTask) {
            return; // Don't create duplicate tasks
        }

        // Create counsellor task
        $this->createCounsellorTask($student, $riskScore);

        // Notify teacher if academic help is needed
        if ($this->needsAcademicIntervention($riskScore)) {
            $this->notifyTeacher($teacher, $student, $riskScore);
        }

        Log::info('Student risk processed', [
            'student_id' => $student->id,
            'risk_score' => $riskScore->overall_risk,
            'teacher_notified' => $this->needsAcademicIntervention($riskScore),
        ]);
    }

    /**
     * Create counsellor task for at-risk student
     */
    protected function createCounsellorTask(Student $student, StudentRiskScore $riskScore): CounsellorTask
    {
        $riskFactors = $riskScore->risk_factors ?? [];
        $priority = $this->calculateTaskPriority($riskScore->overall_risk);
        
        $description = "Student showing high risk indicators:\n";
        foreach ($riskFactors as $factor => $value) {
            $description .= "• " . ucfirst(str_replace('_', ' ', $factor)) . ": " . round($value * 100) . "%\n";
        }
        $description .= "\nImmediate intervention required.";

        return CounsellorTask::create([
            'student_id' => $student->id,
            'task_type' => 'performance_drop',
            'priority' => $priority,
            'title' => "High Risk Student: {$student->user->name}",
            'description' => $description,
            'due_date' => now()->addDays(2),
            'auto_created' => true,
        ]);
    }

    /**
     * Calculate task priority based on risk score
     */
    protected function calculateTaskPriority(float $riskScore): string
    {
        return match (true) {
            $riskScore >= 0.9 => 'urgent',
            $riskScore >= 0.8 => 'high',
            $riskScore >= 0.7 => 'medium',
            default => 'low',
        };
    }

    /**
     * Check if academic intervention is needed
     */
    protected function needsAcademicIntervention(StudentRiskScore $riskScore): bool
    {
        $riskFactors = $riskScore->risk_factors ?? [];
        
        // Academic intervention needed if performance risk is high
        return ($riskFactors['performance_risk'] ?? 0) >= 0.6;
    }

    /**
     * Notify teacher about at-risk student
     */
    protected function notifyTeacher(User $teacher, Student $student, StudentRiskScore $riskScore): bool
    {
        $riskFactors = $riskScore->risk_factors ?? [];
        $riskPercentage = round($riskScore->overall_risk * 100);
        
        $message = "🚨 Student Alert: {$student->user->name}\n\n";
        $message .= "Risk Level: {$riskPercentage}% (High)\n\n";
        $message .= "Key Concerns:\n";
        
        if (($riskFactors['attendance_risk'] ?? 0) >= 0.6) {
            $message .= "• Poor attendance pattern\n";
        }
        if (($riskFactors['performance_risk'] ?? 0) >= 0.6) {
            $message .= "• Declining academic performance\n";
        }
        if (($riskFactors['payment_risk'] ?? 0) >= 0.6) {
            $message .= "• Fee payment issues\n";
        }
        
        $message .= "\nSuggested Actions:\n";
        $message .= "• Provide extra attention in class\n";
        $message .= "• Offer additional practice materials\n";
        $message .= "• Consider one-on-one discussion\n";
        $message .= "• Monitor progress closely\n\n";
        $message .= "Counsellor has been notified for follow-up.";

        // Send WhatsApp message
        $whatsappSuccess = false;
        if ($teacher->phone) {
            $whatsappSuccess = $this->whatsAppService->sendText($teacher->phone, $message);
        }

        // Send dashboard notification
        $notificationSuccess = $this->notificationService->send(
            $teacher->id,
            "Student Risk Alert: {$student->user->name}",
            "Student showing {$riskPercentage}% risk level. Academic intervention recommended.",
            'warning'
        );

        return $whatsappSuccess || $notificationSuccess;
    }

    /**
     * Send weekly risk summary to teachers
     */
    public function sendWeeklyRiskSummary(): void
    {
        $teachers = User::role('teacher')->with('batches')->get();

        foreach ($teachers as $teacher) {
            $this->sendTeacherWeeklyRiskSummary($teacher);
        }
    }

    /**
     * Send weekly risk summary to a specific teacher
     */
    protected function sendTeacherWeeklyRiskSummary(User $teacher): bool
    {
        $batches = $teacher->batches;
        $totalStudents = 0;
        $atRiskStudents = 0;
        $riskDetails = [];

        foreach ($batches as $batch) {
            $batchStudents = $batch->students()->count();
            $batchRiskStudents = $batch->students()
                ->whereHas('riskScore', function ($query) {
                    $query->where('overall_risk', '>=', 0.7);
                })
                ->count();

            $totalStudents += $batchStudents;
            $atRiskStudents += $batchRiskStudents;

            if ($batchRiskStudents > 0) {
                $riskDetails[] = "{$batch->name}: {$batchRiskStudents}/{$batchStudents} at risk";
            }
        }

        if ($totalStudents === 0) {
            return false; // No students to report
        }

        $riskPercentage = round(($atRiskStudents / $totalStudents) * 100);

        $message = "📊 Weekly Risk Summary for {$teacher->name}\n\n";
        $message .= "Total Students: {$totalStudents}\n";
        $message .= "At Risk: {$atRiskStudents} ({$riskPercentage}%)\n\n";

        if (!empty($riskDetails)) {
            $message .= "Batch Breakdown:\n";
            foreach ($riskDetails as $detail) {
                $message .= "• {$detail}\n";
            }
            $message .= "\nPlease provide extra attention to at-risk students. 📚";
        } else {
            $message .= "Great news! No students are currently at high risk. 🎉\n";
            $message .= "Keep up the excellent work!";
        }

        return $this->whatsAppService->sendText($teacher->phone, $message);
    }

    /**
     * Get teacher alert statistics
     */
    public function getTeacherAlertStats(int $teacherId, int $days = 30): array
    {
        $startDate = now()->subDays($days);
        
        $teacher = User::find($teacherId);
        $batches = $teacher->batches;
        
        $totalStudents = $batches->sum(function ($batch) {
            return $batch->students()->count();
        });

        $atRiskStudents = $batches->sum(function ($batch) {
            return $batch->students()
                ->whereHas('riskScore', function ($query) {
                    $query->where('overall_risk', '>=', 0.7);
                })
                ->count();
        });

        $tasksCreated = CounsellorTask::whereIn('student_id', function ($query) use ($batches) {
            $query->select('students.id')
                ->from('students')
                ->whereIn('batch_id', $batches->pluck('id'));
        })
        ->where('created_at', '>=', $startDate)
        ->where('auto_created', true)
        ->count();

        return [
            'total_students' => $totalStudents,
            'at_risk_students' => $atRiskStudents,
            'risk_percentage' => $totalStudents > 0 ? round(($atRiskStudents / $totalStudents) * 100, 2) : 0,
            'tasks_created' => $tasksCreated,
            'alerts_sent' => $this->getAlertsSentCount($teacherId, $startDate),
        ];
    }

    /**
     * Get count of alerts sent to teacher
     */
    protected function getAlertsSentCount(int $teacherId, $startDate): int
    {
        // This would integrate with your notification system
        // For now, estimate based on tasks created
        return CounsellorTask::whereHas('student.batch', function ($query) use ($teacherId) {
            $query->where('teacher_id', $teacherId);
        })
        ->where('created_at', '>=', $startDate)
        ->where('auto_created', true)
        ->count();
    }

    /**
     * Process immediate risk alerts for critical cases
     */
    public function processImmediateRiskAlerts(): void
    {
        $criticalStudents = Student::whereHas('riskScore', function ($query) {
            $query->where('overall_risk', '>=', 0.9); // 90% risk threshold
        })
        ->with(['riskScore', 'batches.teacher', 'user'])
        ->get();

        foreach ($criticalStudents as $student) {
            $this->sendImmediateAlert($student);
        }
    }

    /**
     * Send immediate alert for critical risk student
     */
    protected function sendImmediateAlert(Student $student): void
    {
        $primaryBatch = $student->batches()->first();
        $teacher = $primaryBatch?->teacher;
        $riskScore = $student->riskScore;
        
        if (!$teacher || !$riskScore) {
            return;
        }

        $message = "🚨 URGENT: Critical Risk Alert\n\n";
        $message .= "Student: {$student->user->name}\n";
        $message .= "Batch: {$primaryBatch->name}\n";
        $message .= "Risk Level: " . round($riskScore->overall_risk * 100) . "% (CRITICAL)\n\n";
        $message .= "IMMEDIATE ACTION REQUIRED\n";
        $message .= "Please contact the student and counsellor immediately.";

        // Send to teacher
        if ($teacher->phone) {
            $this->whatsAppService->sendText($teacher->phone, $message);
        }

        // Also notify owner/admin
        $owners = User::role('owner')->get();

        foreach ($owners as $owner) {
            if ($owner->phone) {
                $this->whatsAppService->sendText($owner->phone, $message);
            }
        }

        Log::critical('Critical risk alert sent', [
            'student_id' => $student->id,
            'risk_score' => $riskScore->overall_risk,
            'teacher_id' => $teacher->id,
        ]);
    }
}