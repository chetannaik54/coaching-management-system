<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\User;
use App\Models\Student;
use App\Models\CalendarEvent;
use App\Services\WhatsAppService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class ScheduleAutomationService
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
     * Process schedule change notifications
     */
    public function processScheduleChanges(): void
    {
        // Get recent schedule changes (within last hour)
        $recentChanges = $this->getRecentScheduleChanges();
        
        foreach ($recentChanges as $change) {
            $this->processScheduleChange($change);
        }

        Log::info('Schedule changes processed', [
            'changes_processed' => $recentChanges->count(),
        ]);
    }

    /**
     * Get recent schedule changes
     */
    protected function getRecentScheduleChanges(): Collection
    {
        // This would integrate with your timetable system
        // For now, check for calendar events updated in the last hour
        return CalendarEvent::where('updated_at', '>=', now()->subHour())
            ->where('updated_at', '!=', 'created_at') // Only updates, not new events
            ->with(['batch.teacher', 'batch.students.user'])
            ->get();
    }

    /**
     * Process a single schedule change
     */
    protected function processScheduleChange(CalendarEvent $event): void
    {
        $batch = $event->batch;
        
        if (!$batch) {
            return;
        }

        $teacher = $batch->teacher;
        $students = $batch->students;

        // Notify teacher
        if ($teacher) {
            $this->notifyTeacherOfScheduleChange($teacher, $event);
        }

        // Notify students
        foreach ($students as $student) {
            $this->notifyStudentOfScheduleChange($student, $event);
        }

        Log::info('Schedule change processed', [
            'event_id' => $event->id,
            'batch_id' => $batch->id,
            'teacher_notified' => $teacher ? true : false,
            'students_notified' => $students->count(),
        ]);
    }

    /**
     * Notify teacher of schedule change
     */
    protected function notifyTeacherOfScheduleChange(User $teacher, CalendarEvent $event): bool
    {
        $batch = $event->batch;
        $eventDate = Carbon::parse($event->start_date)->format('d M Y');
        $eventTime = Carbon::parse($event->start_time)->format('g:i A');
        
        $message = "📅 Schedule Update: {$batch->name}\n\n";
        $message .= "Event: {$event->title}\n";
        $message .= "Date: {$eventDate}\n";
        $message .= "Time: {$eventTime}\n";
        
        if ($event->description) {
            $message .= "Details: {$event->description}\n";
        }
        
        $message .= "\nStudents have been automatically notified.";

        // Send WhatsApp notification
        $whatsappSuccess = false;
        if ($teacher->phone) {
            $whatsappSuccess = $this->whatsAppService->sendText($teacher->phone, $message);
        }

        // Send dashboard notification
        $notificationSuccess = $this->notificationService->send(
            $teacher->id,
            "Schedule Change: {$batch->name}",
            "Class schedule updated for {$eventDate} at {$eventTime}",
            'info'
        );

        return $whatsappSuccess || $notificationSuccess;
    }

    /**
     * Notify student of schedule change
     */
    protected function notifyStudentOfScheduleChange(Student $student, CalendarEvent $event): bool
    {
        $batch = $event->batch;
        $eventDate = Carbon::parse($event->start_date)->format('d M Y');
        $eventTime = Carbon::parse($event->start_time)->format('g:i A');
        
        $message = "📅 Class Schedule Update\n\n";
        $message .= "Hi {$student->user->name}!\n\n";
        $message .= "Your {$batch->name} class schedule has been updated:\n\n";
        $message .= "Event: {$event->title}\n";
        $message .= "Date: {$eventDate}\n";
        $message .= "Time: {$eventTime}\n";
        
        if ($event->description) {
            $message .= "Details: {$event->description}\n";
        }
        
        $message .= "\nPlease make note of this change. See you in class! 📚";

        // Send to student
        $studentSuccess = false;
        if ($student->user->phone) {
            $studentSuccess = $this->whatsAppService->sendText($student->user->phone, $message);
        }

        // Send to parent if different phone number
        $parentSuccess = false;
        if ($student->parent_phone && $student->parent_phone !== $student->user->phone) {
            $parentMessage = "📅 Class Schedule Update for {$student->user->name}\n\n";
            $parentMessage .= "Class: {$batch->name}\n";
            $parentMessage .= "Date: {$eventDate}\n";
            $parentMessage .= "Time: {$eventTime}\n";
            $parentMessage .= "\nPlease ensure your child is aware of this schedule change.";
            
            $parentSuccess = $this->whatsAppService->sendText($student->parent_phone, $parentMessage);
        }

        return $studentSuccess || $parentSuccess;
    }

    /**
     * Detect and alert about schedule conflicts
     */
    public function detectScheduleConflicts(): void
    {
        $conflicts = $this->findScheduleConflicts();
        
        foreach ($conflicts as $conflict) {
            $this->alertScheduleConflict($conflict);
        }

        Log::info('Schedule conflicts detected', [
            'conflicts_found' => count($conflicts),
        ]);
    }

    /**
     * Find schedule conflicts
     */
    protected function findScheduleConflicts(): array
    {
        $conflicts = [];
        
        // Get all events for the next 7 days
        $events = CalendarEvent::whereBetween('start_date', [
            now()->toDateString(),
            now()->addDays(7)->toDateString()
        ])
        ->with(['batch.teacher'])
        ->orderBy('start_date')
        ->orderBy('start_time')
        ->get();

        // Group by teacher and date
        $teacherSchedules = $events->groupBy(function ($event) {
            return $event->batch->teacher_id . '_' . $event->start_date;
        });

        foreach ($teacherSchedules as $key => $dayEvents) {
            $conflicts = array_merge($conflicts, $this->findTimeConflicts($dayEvents));
        }

        return $conflicts;
    }

    /**
     * Find time conflicts in a day's events
     */
    protected function findTimeConflicts(Collection $events): array
    {
        $conflicts = [];
        $sortedEvents = $events->sortBy('start_time');
        
        for ($i = 0; $i < $sortedEvents->count() - 1; $i++) {
            $currentEvent = $sortedEvents->values()[$i];
            $nextEvent = $sortedEvents->values()[$i + 1];
            
            $currentEnd = Carbon::parse($currentEvent->start_date . ' ' . $currentEvent->start_time)
                ->addMinutes($currentEvent->duration ?? 60);
            $nextStart = Carbon::parse($nextEvent->start_date . ' ' . $nextEvent->start_time);
            
            if ($currentEnd > $nextStart) {
                $conflicts[] = [
                    'teacher' => $currentEvent->batch->teacher,
                    'event1' => $currentEvent,
                    'event2' => $nextEvent,
                    'overlap_minutes' => $currentEnd->diffInMinutes($nextStart),
                ];
            }
        }
        
        return $conflicts;
    }

    /**
     * Alert about schedule conflict
     */
    protected function alertScheduleConflict(array $conflict): void
    {
        $teacher = $conflict['teacher'];
        $event1 = $conflict['event1'];
        $event2 = $conflict['event2'];
        
        if (!$teacher) {
            return;
        }

        $message = "⚠️ Schedule Conflict Detected\n\n";
        $message .= "Hi {$teacher->name}, you have overlapping classes:\n\n";
        $message .= "1. {$event1->title} ({$event1->batch->name})\n";
        $message .= "   Time: " . Carbon::parse($event1->start_time)->format('g:i A') . "\n\n";
        $message .= "2. {$event2->title} ({$event2->batch->name})\n";
        $message .= "   Time: " . Carbon::parse($event2->start_time)->format('g:i A') . "\n\n";
        $message .= "Please contact admin to resolve this conflict.";

        // Notify teacher
        if ($teacher->phone) {
            $this->whatsAppService->sendText($teacher->phone, $message);
        }

        // Notify admin
        $admins = User::whereHas('role', function ($query) {
            $query->whereIn('name', ['admin', 'owner']);
        })->get();

        // Notify admin
        $admins = User::role(['admin', 'owner'])->get();

        foreach ($admins as $admin) {
            $adminMessage = "⚠️ Schedule Conflict Alert\n\n";
            $adminMessage .= "Teacher: {$teacher->name}\n";
            $adminMessage .= "Conflict between:\n";
            $adminMessage .= "• {$event1->title} at " . Carbon::parse($event1->start_time)->format('g:i A') . "\n";
            $adminMessage .= "• {$event2->title} at " . Carbon::parse($event2->start_time)->format('g:i A') . "\n";
            $adminMessage .= "\nPlease resolve immediately.";
            
            if ($admin->phone) {
                $this->whatsAppService->sendText($admin->phone, $adminMessage);
            }
        }

        Log::warning('Schedule conflict detected', [
            'teacher_id' => $teacher->id,
            'event1_id' => $event1->id,
            'event2_id' => $event2->id,
            'overlap_minutes' => $conflict['overlap_minutes'],
        ]);
    }

    /**
     * Send daily schedule reminders to teachers
     */
    public function sendDailyScheduleReminders(): void
    {
        $tomorrow = now()->addDay();
        
        $events = CalendarEvent::whereDate('start_date', $tomorrow->toDateString())
            ->with(['batch.teacher'])
            ->get();

        $teacherEvents = $events->groupBy('batch.teacher_id');

        foreach ($teacherEvents as $teacherId => $events) {
            $teacher = $events->first()->batch->teacher;
            if ($teacher) {
                $this->sendTeacherDailyReminder($teacher, $events);
            }
        }

        Log::info('Daily schedule reminders sent', [
            'teachers_notified' => $teacherEvents->count(),
            'date' => $tomorrow->toDateString(),
        ]);
    }

    /**
     * Send daily schedule reminder to teacher
     */
    protected function sendTeacherDailyReminder(User $teacher, Collection $events): bool
    {
        $date = $events->first()->start_date;
        $formattedDate = Carbon::parse($date)->format('d M Y (l)');
        
        $message = "📅 Tomorrow's Schedule - {$formattedDate}\n\n";
        $message .= "Hi {$teacher->name}! Here are your classes:\n\n";

        $sortedEvents = $events->sortBy('start_time');
        
        foreach ($sortedEvents as $event) {
            $time = Carbon::parse($event->start_time)->format('g:i A');
            $message .= "• {$time} - {$event->title}\n";
            $message .= "  Batch: {$event->batch->name}\n";
            if ($event->description) {
                $message .= "  Notes: {$event->description}\n";
            }
            $message .= "\n";
        }
        
        $message .= "Have a great day teaching! 👨‍🏫";

        return $this->whatsAppService->sendText($teacher->phone, $message);
    }

    /**
     * Get schedule automation statistics
     */
    public function getScheduleAutomationStats(int $days = 7): array
    {
        $startDate = now()->subDays($days);
        
        return [
            'schedule_changes' => CalendarEvent::where('updated_at', '>=', $startDate)
                ->where('updated_at', '!=', 'created_at')
                ->count(),
            'conflicts_detected' => $this->getConflictsDetectedCount($startDate),
            'reminders_sent' => $this->getRemindersCount($startDate),
            'teachers_notified' => $this->getTeachersNotifiedCount($startDate),
        ];
    }

    /**
     * Get conflicts detected count
     */
    protected function getConflictsDetectedCount($startDate): int
    {
        // This would be tracked in a conflicts log table
        // For now, estimate based on events
        return 0;
    }

    /**
     * Get reminders sent count
     */
    protected function getRemindersCount($startDate): int
    {
        // This would be tracked in message logs
        // For now, estimate based on days
        return now()->diffInDays($startDate);
    }

    /**
     * Get teachers notified count
     */
    protected function getTeachersNotifiedCount($startDate): int
    {
        return User::role('teacher')->count();
    }

    /**
     * Handle emergency schedule changes
     */
    public function handleEmergencyScheduleChange(CalendarEvent $event, string $reason): void
    {
        $batch = $event->batch;
        
        if (!$batch) {
            return;
        }

        $teacher = $batch->teacher;
        $students = $batch->students;
        
        $eventDate = Carbon::parse($event->start_date)->format('d M Y');
        $eventTime = Carbon::parse($event->start_time)->format('g:i A');

        // Emergency notification to teacher
        if ($teacher && $teacher->phone) {
            $message = "🚨 URGENT: Emergency Schedule Change\n\n";
            $message .= "Class: {$batch->name}\n";
            $message .= "Date: {$eventDate}\n";
            $message .= "Time: {$eventTime}\n";
            $message .= "Reason: {$reason}\n\n";
            $message .= "Students are being notified immediately.";
            
            $this->whatsAppService->sendText($teacher->phone, $message);
        }

        // Emergency notification to students
        foreach ($students as $student) {
            if ($student->user->phone) {
                $message = "🚨 URGENT: Class Schedule Change\n\n";
                $message .= "Hi {$student->user->name}!\n\n";
                $message .= "IMPORTANT UPDATE for {$batch->name}:\n";
                $message .= "Date: {$eventDate}\n";
                $message .= "Time: {$eventTime}\n";
                $message .= "Reason: {$reason}\n\n";
                $message .= "Please check with your teacher for details.";
                
                $this->whatsAppService->sendText($student->user->phone, $message);
            }
        }

        Log::critical('Emergency schedule change processed', [
            'event_id' => $event->id,
            'batch_id' => $batch->id,
            'reason' => $reason,
            'students_notified' => $students->count(),
        ]);
    }
}