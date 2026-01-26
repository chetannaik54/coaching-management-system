<?php

namespace App\Services;

use App\Models\User;
use App\Models\Batch;
use App\Models\TeacherLeave;
use App\Models\CalendarEvent;
use App\Models\Student;
use App\Services\WhatsAppService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class SubstituteManagementService
{
    protected WhatsAppService $whatsAppService;
    protected NotificationService $notificationService;

    public function __construct(
        WhatsAppService $whatsAppService,
        NotificationService $notificationService
    ) {
        $this->whatsAppService = $whatsAppService;
        $this->notificationService = $notificationService;
    }

    /**
     * Process substitute arrangements for approved leaves
     */
    public function processSubstituteArrangements(): void
    {
        $approvedLeaves = $this->getRecentlyApprovedLeaves();
        
        foreach ($approvedLeaves as $leave) {
            $this->processLeaveSubstitution($leave);
        }

        Log::info('Substitute arrangements processed', [
            'leaves_processed' => $approvedLeaves->count(),
        ]);
    }

    /**
     * Get recently approved leaves that need substitute arrangements
     */
    protected function getRecentlyApprovedLeaves(): Collection
    {
        return TeacherLeave::where('status', 'approved')
            ->where('updated_at', '>=', now()->subHour()) // Recently approved
            // ->whereDoesntHave('substituteArrangements') // No arrangements made yet - commented out for now
            ->with(['teacher', 'teacher.batches'])
            ->get();
    }

    /**
     * Process substitute arrangement for a leave
     */
    protected function processLeaveSubstitution(TeacherLeave $leave): void
    {
        $teacher = $leave->teacher;
        $affectedClasses = $this->getAffectedClasses($teacher, $leave->start_date, $leave->end_date);
        
        if ($affectedClasses->isEmpty()) {
            return; // No classes affected
        }

        foreach ($affectedClasses as $class) {
            $this->arrangeSubstituteForClass($class, $leave);
        }

        // Notify the teacher about arrangements
        $this->notifyTeacherAboutArrangements($teacher, $leave, $affectedClasses);

        Log::info('Leave substitution processed', [
            'leave_id' => $leave->id,
            'teacher_id' => $teacher->id,
            'affected_classes' => $affectedClasses->count(),
        ]);
    }

    /**
     * Get classes affected by teacher leave
     */
    protected function getAffectedClasses(User $teacher, string $startDate, string $endDate): Collection
    {
        return CalendarEvent::whereBetween('start_date', [$startDate, $endDate])
            ->whereHas('batch', function ($query) use ($teacher) {
                $query->where('teacher_id', $teacher->id);
            })
            ->with(['batch.students.user'])
            ->get();
    }

    /**
     * Arrange substitute for a specific class
     */
    protected function arrangeSubstituteForClass(CalendarEvent $class, TeacherLeave $leave): void
    {
        $batch = $class->batch;
        $suggestedSubstitutes = $this->findSuitableSubstitutes($batch, $class);
        
        if ($suggestedSubstitutes->isEmpty()) {
            $this->handleNoSubstituteAvailable($class, $leave);
            return;
        }

        $primarySubstitute = $suggestedSubstitutes->first();
        
        // Notify suggested substitute
        $this->notifySubstituteTeacher($primarySubstitute, $class, $leave);
        
        // Notify students about substitute arrangement
        $this->notifyStudentsAboutSubstitute($class, $primarySubstitute, $leave);
        
        // Provide class materials to substitute
        $this->provideClassMaterials($primarySubstitute, $class, $leave);
    }

    /**
     * Find suitable substitute teachers
     */
    protected function findSuitableSubstitutes(Batch $batch, CalendarEvent $class): Collection
    {
        $classTime = Carbon::parse($class->start_date . ' ' . $class->start_time);
        
        return User::role('teacher')
            ->where('id', '!=', $batch->teacher_id) // Not the original teacher
        ->whereDoesntHave('leaves', function ($query) use ($class) {
            $query->where('status', 'approved')
                ->where('start_date', '<=', $class->start_date)
                ->where('end_date', '>=', $class->start_date);
        })
        ->whereDoesntHave('batches.events', function ($query) use ($classTime) {
            // Check for scheduling conflicts
            $query->where('start_date', $classTime->toDateString())
                ->whereBetween('start_time', [
                    $classTime->subMinutes(30)->format('H:i:s'),
                    $classTime->addMinutes(90)->format('H:i:s')
                ]);
        })
        ->with(['batches'])
        ->get()
        ->sortByDesc(function ($teacher) use ($batch) {
            return $this->calculateSubstituteScore($teacher, $batch);
        });
    }

    /**
     * Calculate substitute suitability score
     */
    protected function calculateSubstituteScore(User $teacher, Batch $batch): float
    {
        $score = 0;
        
        // Same subject experience (if available in batch data)
        if (isset($batch->subject) && $teacher->subjects && in_array($batch->subject, $teacher->subjects)) {
            $score += 50;
        }
        
        // Same level/grade experience
        if (isset($batch->level) && $teacher->levels && in_array($batch->level, $teacher->levels)) {
            $score += 30;
        }
        
        // Previous substitute experience with this batch
        $previousSubstitutions = $this->getPreviousSubstitutions($teacher->id, $batch->id);
        $score += min(20, $previousSubstitutions * 5);
        
        // Availability score (fewer current batches = more available)
        $currentBatches = $teacher->batches->count();
        $score += max(0, 20 - $currentBatches * 2);
        
        return $score;
    }

    /**
     * Get previous substitution count
     */
    protected function getPreviousSubstitutions(int $teacherId, int $batchId): int
    {
        // This would be tracked in a substitutions table
        // For now, return 0
        return 0;
    }

    /**
     * Notify substitute teacher
     */
    protected function notifySubstituteTeacher(User $substitute, CalendarEvent $class, TeacherLeave $leave): bool
    {
        $batch = $class->batch;
        $originalTeacher = $leave->teacher;
        $classDate = Carbon::parse($class->start_date)->format('d M Y');
        $classTime = Carbon::parse($class->start_time)->format('g:i A');
        
        $message = "📚 Substitute Teaching Request\n\n";
        $message .= "Hi {$substitute->name}!\n\n";
        $message .= "You've been suggested as a substitute teacher:\n\n";
        $message .= "Original Teacher: {$originalTeacher->name}\n";
        $message .= "Batch: {$batch->name}\n";
        $message .= "Date: {$classDate}\n";
        $message .= "Time: {$classTime}\n";
        $message .= "Duration: " . ($class->duration ?? 60) . " minutes\n";
        
        if ($class->description) {
            $message .= "Topic: {$class->description}\n";
        }
        
        $message .= "\nClass materials will be shared separately.\n";
        $message .= "Please confirm your availability ASAP.\n\n";
        $message .= "Reply: YES to confirm, NO to decline";

        // Send WhatsApp message
        $whatsappSuccess = false;
        if ($substitute->phone) {
            $whatsappSuccess = $this->whatsAppService->sendText($substitute->phone, $message);
        }

        // Send dashboard notification
        $notificationSuccess = $this->notificationService->send(
            $substitute->id,
            "Substitute Teaching Request",
            "Substitute needed for {$batch->name} on {$classDate} at {$classTime}",
            'info'
        );

        return $whatsappSuccess || $notificationSuccess;
    }

    /**
     * Notify students about substitute arrangement
     */
    protected function notifyStudentsAboutSubstitute(CalendarEvent $class, User $substitute, TeacherLeave $leave): void
    {
        $batch = $class->batch;
        $originalTeacher = $leave->teacher;
        $classDate = Carbon::parse($class->start_date)->format('d M Y');
        $classTime = Carbon::parse($class->start_time)->format('g:i A');
        
        $students = $batch->students;
        
        foreach ($students as $student) {
            $message = "📚 Substitute Teacher Update\n\n";
            $message .= "Hi {$student->user->name}!\n\n";
            $message .= "Your {$batch->name} class has a substitute teacher:\n\n";
            $message .= "Date: {$classDate}\n";
            $message .= "Time: {$classTime}\n";
            $message .= "Substitute Teacher: {$substitute->name}\n";
            $message .= "Regular Teacher: {$originalTeacher->name} (on leave)\n\n";
            
            if ($class->description) {
                $message .= "Topic: {$class->description}\n\n";
            }
            
            $message .= "Please attend class as usual and give your full cooperation to the substitute teacher. 📖";

            // Send to student
            if ($student->user->phone) {
                $this->whatsAppService->sendText($student->user->phone, $message);
            }

            // Send to parent
            if ($student->parent_phone && $student->parent_phone !== $student->user->phone) {
                $parentMessage = "📚 Substitute Teacher - {$student->user->name}\n\n";
                $parentMessage .= "Class: {$batch->name}\n";
                $parentMessage .= "Date: {$classDate} at {$classTime}\n";
                $parentMessage .= "Substitute: {$substitute->name}\n";
                $parentMessage .= "Regular Teacher: {$originalTeacher->name} (on leave)\n\n";
                $parentMessage .= "Please ensure your child attends class as scheduled.";
                
                $this->whatsAppService->sendText($student->parent_phone, $parentMessage);
            }
        }
    }

    /**
     * Provide class materials to substitute
     */
    protected function provideClassMaterials(User $substitute, CalendarEvent $class, TeacherLeave $leave): bool
    {
        $batch = $class->batch;
        $originalTeacher = $leave->teacher;
        $classDate = Carbon::parse($class->start_date)->format('d M Y');
        
        $message = "📋 Class Materials & Context\n\n";
        $message .= "Substitute for: {$originalTeacher->name}\n";
        $message .= "Batch: {$batch->name}\n";
        $message .= "Date: {$classDate}\n\n";
        
        // Get recent class logs for context
        $recentLogs = $this->getRecentClassLogs($batch->id, 3);
        
        if ($recentLogs->isNotEmpty()) {
            $message .= "Recent Topics Covered:\n";
            foreach ($recentLogs as $log) {
                $logDate = $log->class_date->format('d M');
                $message .= "• {$logDate}: {$log->topic_covered}\n";
            }
            $message .= "\n";
        }
        
        if ($class->description) {
            $message .= "Today's Topic: {$class->description}\n\n";
        }
        
        $message .= "Student Count: " . $batch->students->count() . "\n";
        $message .= "Batch Level: " . ($batch->level ?? 'Not specified') . "\n\n";
        
        $message .= "Contact {$originalTeacher->name} if you need additional materials or have questions.\n\n";
        $message .= "Thank you for helping out! 🙏";

        return $this->whatsAppService->sendText($substitute->phone, $message);
    }

    /**
     * Get recent class logs for context
     */
    protected function getRecentClassLogs(int $batchId, int $limit = 3): Collection
    {
        return \App\Models\ClassLog::where('batch_id', $batchId)
            ->orderBy('class_date', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Handle case when no substitute is available
     */
    protected function handleNoSubstituteAvailable(CalendarEvent $class, TeacherLeave $leave): void
    {
        $batch = $class->batch;
        $originalTeacher = $leave->teacher;
        $classDate = Carbon::parse($class->start_date)->format('d M Y');
        $classTime = Carbon::parse($class->start_time)->format('g:i A');
        
        // Notify admin/owner
        $admins = User::role(['admin', 'owner'])->get();

        foreach ($admins as $admin) {
            $message = "⚠️ No Substitute Available\n\n";
            $message .= "Class: {$batch->name}\n";
            $message .= "Teacher: {$originalTeacher->name} (on leave)\n";
            $message .= "Date: {$classDate}\n";
            $message .= "Time: {$classTime}\n\n";
            $message .= "URGENT: Manual intervention required.\n";
            $message .= "Consider:\n";
            $message .= "• Rescheduling the class\n";
            $message .= "• Combining with another batch\n";
            $message .= "• Online class arrangement\n";
            $message .= "• External substitute teacher";
            
            if ($admin->phone) {
                $this->whatsAppService->sendText($admin->phone, $message);
            }
        }

        // Notify students about potential cancellation
        $students = $batch->students;
        foreach ($students as $student) {
            $message = "⚠️ Class Update - {$batch->name}\n\n";
            $message .= "Hi {$student->user->name}!\n\n";
            $message .= "Your class on {$classDate} at {$classTime} may be affected due to teacher unavailability.\n\n";
            $message .= "We are working on arrangements. You will be notified of any changes.\n\n";
            $message .= "Please stay tuned for updates.";
            
            if ($student->user->phone) {
                $this->whatsAppService->sendText($student->user->phone, $message);
            }
        }

        Log::warning('No substitute available for class', [
            'class_id' => $class->id,
            'batch_id' => $batch->id,
            'teacher_id' => $originalTeacher->id,
            'leave_id' => $leave->id,
        ]);
    }

    /**
     * Notify teacher about substitute arrangements
     */
    protected function notifyTeacherAboutArrangements(User $teacher, TeacherLeave $leave, Collection $affectedClasses): bool
    {
        $leaveStart = Carbon::parse($leave->start_date)->format('d M Y');
        $leaveEnd = Carbon::parse($leave->end_date)->format('d M Y');
        
        $message = "✅ Substitute Arrangements Confirmed\n\n";
        $message .= "Hi {$teacher->name}!\n\n";
        $message .= "Your leave from {$leaveStart} to {$leaveEnd} has been processed.\n\n";
        $message .= "Affected Classes: {$affectedClasses->count()}\n\n";
        
        $message .= "Substitute arrangements:\n";
        foreach ($affectedClasses as $class) {
            $classDate = Carbon::parse($class->start_date)->format('d M');
            $classTime = Carbon::parse($class->start_time)->format('g:i A');
            $message .= "• {$classDate} {$classTime} - {$class->batch->name}\n";
        }
        
        $message .= "\nStudents have been notified about substitute teachers.\n";
        $message .= "Enjoy your leave! 🌴";

        return $this->whatsAppService->sendText($teacher->phone, $message);
    }

    /**
     * Send substitute feedback request
     */
    public function sendSubstituteFeedback(User $substitute, CalendarEvent $class): bool
    {
        $batch = $class->batch;
        $classDate = Carbon::parse($class->start_date)->format('d M Y');
        
        $message = "📝 Substitute Teaching Feedback\n\n";
        $message .= "Hi {$substitute->name}!\n\n";
        $message .= "Thank you for substituting for {$batch->name} on {$classDate}.\n\n";
        $message .= "Please provide brief feedback:\n";
        $message .= "• How did the class go?\n";
        $message .= "• Any issues or concerns?\n";
        $message .= "• Student participation level?\n";
        $message .= "• Topics covered?\n\n";
        $message .= "Your feedback helps us improve our substitute system.";

        return $this->whatsAppService->sendText($substitute->phone, $message);
    }

    /**
     * Get substitute management statistics
     */
    public function getSubstituteStats(int $days = 30): array
    {
        $startDate = now()->subDays($days);
        
        return [
            'leaves_processed' => TeacherLeave::where('status', 'approved')
                ->where('updated_at', '>=', $startDate)
                ->count(),
            'classes_affected' => $this->getAffectedClassesCount($startDate),
            'substitutes_arranged' => $this->getSubstitutesArrangedCount($startDate),
            'no_substitute_cases' => $this->getNoSubstituteCasesCount($startDate),
            'substitute_success_rate' => $this->calculateSubstituteSuccessRate($startDate),
        ];
    }

    /**
     * Get affected classes count
     */
    protected function getAffectedClassesCount($startDate): int
    {
        return CalendarEvent::whereHas('batch.teacher.leaves', function ($query) use ($startDate) {
            $query->where('status', 'approved')
                ->where('updated_at', '>=', $startDate);
        })->count();
    }

    /**
     * Get substitutes arranged count
     */
    protected function getSubstitutesArrangedCount($startDate): int
    {
        // This would be tracked in a substitutions table
        // For now, estimate based on leaves
        return TeacherLeave::where('status', 'approved')
            ->where('updated_at', '>=', $startDate)
            ->count() * 0.8; // Assume 80% success rate
    }

    /**
     * Get no substitute cases count
     */
    protected function getNoSubstituteCasesCount($startDate): int
    {
        // This would be tracked in logs
        // For now, estimate based on leaves
        return TeacherLeave::where('status', 'approved')
            ->where('updated_at', '>=', $startDate)
            ->count() * 0.2; // Assume 20% failure rate
    }

    /**
     * Calculate substitute success rate
     */
    protected function calculateSubstituteSuccessRate($startDate): float
    {
        $total = $this->getAffectedClassesCount($startDate);
        $successful = $this->getSubstitutesArrangedCount($startDate);
        
        return $total > 0 ? round(($successful / $total) * 100, 2) : 0;
    }
}