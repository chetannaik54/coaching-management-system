<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\User;
use App\Models\ClassLog;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ClassLoggingService
{
    protected WhatsAppService $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Process end-of-class triggers for all batches
     */
    public function processEndOfClassTriggers(?Carbon $date = null): void
    {
        $date = $date ?? now();
        
        // Get all batches that should have ended classes by now
        $endedBatches = $this->getEndedBatches($date);
        
        foreach ($endedBatches as $batch) {
            $this->triggerClassLogPrompt($batch, $date);
        }

        Log::info('End-of-class triggers processed', [
            'date' => $date->toDateString(),
            'batches_processed' => $endedBatches->count(),
        ]);
    }

    /**
     * Get batches that have ended classes
     */
    protected function getEndedBatches(Carbon $date): \Illuminate\Database\Eloquent\Collection
    {
        $currentTime = $date->format('H:i:s');
        $currentDay = strtolower($date->format('l')); // monday, tuesday, etc.

        return Batch::where('is_active', true)
            ->where(function ($query) use ($currentTime, $currentDay) {
                // This is a simplified version - you'd need to implement proper schedule checking
                // based on your timetable structure
                $query->where('end_time', '<=', $currentTime);
            })
            ->with('teacher')
            ->get();
    }

    /**
     * Trigger class log prompt for teacher
     */
    protected function triggerClassLogPrompt(Batch $batch, Carbon $date): void
    {
        $teacher = $batch->teacher;
        
        if (!$teacher || !$teacher->phone) {
            Log::warning('No teacher or phone number for batch', [
                'batch_id' => $batch->id,
                'batch_name' => $batch->name,
            ]);
            return;
        }

        // Check if log already exists for today
        if ($this->hasClassLogForToday($batch, $teacher, $date)) {
            return; // Already logged
        }

        $this->sendClassLogPrompt($teacher, $batch, $date);
    }

    /**
     * Check if class log exists for today
     */
    protected function hasClassLogForToday(Batch $batch, User $teacher, Carbon $date): bool
    {
        return ClassLog::where('batch_id', $batch->id)
            ->where('teacher_id', $teacher->id)
            ->whereDate('class_date', $date)
            ->exists();
    }

    /**
     * Send class log prompt to teacher
     */
    protected function sendClassLogPrompt(User $teacher, Batch $batch, Carbon $date): bool
    {
        $message = "📝 Hi {$teacher->name}! Time to log your {$batch->name} class from today ({$date->format('d M Y')}).\n\n";
        $message .= "Please update:\n";
        $message .= "• Topic covered\n";
        $message .= "• Subtopics completed\n";
        $message .= "• Homework assigned\n";
        $message .= "• Student participation notes\n\n";
        $message .= "Login to update: " . route('teacher.dashboard');

        $success = $this->whatsAppService->sendText($teacher->phone, $message);

        Log::info('Class log prompt sent', [
            'teacher_id' => $teacher->id,
            'batch_id' => $batch->id,
            'date' => $date->toDateString(),
            'success' => $success,
        ]);

        return $success;
    }

    /**
     * Create class log entry
     */
    public function createClassLog(array $data): ClassLog
    {
        $classLog = ClassLog::create([
            'batch_id' => $data['batch_id'],
            'teacher_id' => $data['teacher_id'],
            'class_date' => $data['class_date'],
            'topic_covered' => $data['topic_covered'],
            'subtopics_completed' => $data['subtopics_completed'] ?? [],
            'homework_given' => $data['homework_given'],
            'student_participation' => $data['student_participation'],
            'attendance_count' => $data['attendance_count'] ?? null,
            'notes' => $data['notes'] ?? null,
            'curriculum_progress' => $data['curriculum_progress'] ?? null,
        ]);

        Log::info('Class log created', [
            'class_log_id' => $classLog->id,
            'teacher_id' => $data['teacher_id'],
            'batch_id' => $data['batch_id'],
            'date' => $data['class_date'],
        ]);

        return $classLog;
    }

    /**
     * Get class history for batch
     */
    public function getClassHistory(int $batchId, int $limit = 10): \Illuminate\Database\Eloquent\Collection
    {
        return ClassLog::where('batch_id', $batchId)
            ->with('teacher')
            ->orderBy('class_date', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get curriculum progress for batch
     */
    public function getCurriculumProgress(int $batchId): array
    {
        $logs = ClassLog::where('batch_id', $batchId)
            ->orderBy('class_date', 'asc')
            ->get();

        $totalTopics = $logs->count();
        $completedTopics = $logs->where('curriculum_progress', '>=', 100)->count();
        
        $topics = $logs->map(function ($log) {
            return [
                'date' => $log->class_date->format('d M Y'),
                'topic' => $log->topic_covered,
                'subtopics' => $log->subtopics_completed,
                'progress' => $log->curriculum_progress ?? 0,
                'homework' => $log->homework_given,
            ];
        });

        return [
            'total_classes' => $totalTopics,
            'completion_rate' => $totalTopics > 0 ? round(($completedTopics / $totalTopics) * 100, 2) : 0,
            'topics' => $topics,
            'last_updated' => $logs->last()?->class_date?->format('d M Y'),
        ];
    }

    /**
     * Get teacher's class logging statistics
     */
    public function getTeacherLoggingStats(int $teacherId, int $days = 30): array
    {
        $startDate = now()->subDays($days);
        
        $totalClasses = $this->getTeacherClassCount($teacherId, $startDate);
        $loggedClasses = ClassLog::where('teacher_id', $teacherId)
            ->where('created_at', '>=', $startDate)
            ->count();

        return [
            'total_classes' => $totalClasses,
            'logged_classes' => $loggedClasses,
            'logging_rate' => $totalClasses > 0 ? round(($loggedClasses / $totalClasses) * 100, 2) : 0,
            'missing_logs' => max(0, $totalClasses - $loggedClasses),
            'avg_topics_per_class' => $this->getAverageTopicsPerClass($teacherId, $startDate),
        ];
    }

    /**
     * Get teacher's class count (estimated from schedule)
     */
    protected function getTeacherClassCount(int $teacherId, Carbon $startDate): int
    {
        // This would integrate with your timetable system
        // For now, estimate based on batches and days
        $batches = Batch::where('teacher_id', $teacherId)->count();
        $days = now()->diffInDays($startDate);
        
        // Assume average 5 classes per week per batch
        return $batches * $days * (5/7);
    }

    /**
     * Get average topics covered per class
     */
    protected function getAverageTopicsPerClass(int $teacherId, Carbon $startDate): float
    {
        $logs = ClassLog::where('teacher_id', $teacherId)
            ->where('created_at', '>=', $startDate)
            ->get();

        if ($logs->isEmpty()) {
            return 0;
        }

        $totalSubtopics = $logs->sum(function ($log) {
            return is_array($log->subtopics_completed) ? count($log->subtopics_completed) : 0;
        });

        return round($totalSubtopics / $logs->count(), 2);
    }

    /**
     * Send weekly class summary to teacher
     */
    public function sendWeeklyClassSummary(User $teacher): bool
    {
        $stats = $this->getTeacherLoggingStats($teacher->id, 7);
        $batches = Batch::where('teacher_id', $teacher->id)->get();

        $message = "📊 Weekly Class Summary for {$teacher->name}\n\n";
        $message .= "Classes Logged: {$stats['logged_classes']}/{$stats['total_classes']} ({$stats['logging_rate']}%)\n";
        
        if ($stats['missing_logs'] > 0) {
            $message .= "⚠️ Missing Logs: {$stats['missing_logs']} classes\n";
        }
        
        $message .= "📚 Avg Topics/Class: {$stats['avg_topics_per_class']}\n\n";
        
        $message .= "Your Batches:\n";
        foreach ($batches as $batch) {
            $progress = $this->getCurriculumProgress($batch->id);
            $message .= "• {$batch->name}: {$progress['completion_rate']}% complete\n";
        }
        
        $message .= "\nKeep up the great work! 👏";

        return $this->whatsAppService->sendText($teacher->phone, $message);
    }

    /**
     * Get common topics for quick selection
     */
    public function getCommonTopics(int $batchId): array
    {
        $recentTopics = ClassLog::where('batch_id', $batchId)
            ->orderBy('class_date', 'desc')
            ->limit(20)
            ->pluck('topic_covered')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        // Add some common educational topics
        $commonTopics = [
            'Introduction to the topic',
            'Problem solving techniques',
            'Practice exercises',
            'Review and revision',
            'Assessment and evaluation',
            'Group discussion',
            'Practical application',
            'Case study analysis',
        ];

        return array_unique(array_merge($recentTopics, $commonTopics));
    }
}