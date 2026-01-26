<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CounsellorTask;
use App\Services\AutomationEngine;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AcademicAutomationService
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
     * Process test result publication
     */
    public function processTestResultPublication(Test $test): void
    {
        if ($test->results_published_at === null) {
            return; // Results not published yet
        }

        $attempts = TestAttempt::where('test_id', $test->id)
            ->where('status', 'completed')
            ->with('student')
            ->get();

        foreach ($attempts as $attempt) {
            $this->processTestResult($test, $attempt);
        }

        Log::info('Test result publication processed', [
            'test_id' => $test->id,
            'test_title' => $test->title,
            'attempts_processed' => $attempts->count(),
        ]);
    }

    /**
     * Process individual test result
     */
    protected function processTestResult(Test $test, TestAttempt $attempt): void
    {
        $student = $attempt->student;
        
        // Calculate performance metrics
        $percentage = $this->calculatePercentage($attempt);
        $rank = $this->calculateRank($attempt);
        $percentileRank = $this->calculatePercentileRank($attempt);
        
        // Send result notifications
        $this->sendTestResultNotification($student, $test, $attempt, $percentage, $rank);
        
        // Check for performance issues
        $this->checkPerformanceIssues($student, $test, $attempt, $percentage);
        
        // Check for top performance
        if ($percentileRank >= 90) {
            $this->sendTopPerformerAppreciation($student, $test, $attempt, $percentage, $percentileRank);
        }

        // Fire automation trigger
        $testData = $this->buildTestContext($test, $attempt, $student, $percentage, $rank, $percentileRank);
        $this->automationEngine->fireTrigger('test', $testData);
    }

    /**
     * Send test result notification
     */
    protected function sendTestResultNotification(Student $student, Test $test, TestAttempt $attempt, float $percentage, int $rank): bool
    {
        $grade = $this->getGrade($percentage);
        $emoji = $this->getPerformanceEmoji($percentage);
        
        // Message to student
        $studentMessage = "{$emoji} Hi {$student->name}! Your {$test->title} result is out:\n\n📊 Score: {$attempt->obtained_marks}/{$attempt->total_marks} ({$percentage}%)\n🏆 Rank: {$rank}\n📈 Grade: {$grade}\n\n" . $this->getEncouragementMessage($percentage);

        $success = false;
        if ($student->phone) {
            $success = $this->whatsAppService->sendText($student->phone, $studentMessage);
        }

        // Message to parent
        $parentPhone = $student->parent_phone ?? $student->emergency_contact;
        if ($parentPhone) {
            $parentMessage = "📋 {$student->name}'s {$test->title} Result:\n\nScore: {$percentage}% (Rank: {$rank})\nGrade: {$grade}\n\n" . $this->getParentMessage($percentage);
            $this->whatsAppService->sendText($parentPhone, $parentMessage);
        }

        return $success;
    }

    /**
     * Check for performance issues and create interventions
     */
    protected function checkPerformanceIssues(Student $student, Test $test, TestAttempt $attempt, float $percentage): void
    {
        // Check for poor performance (below 50%)
        if ($percentage < 50) {
            $consecutivePoor = $this->getConsecutivePoorResults($student);
            
            if ($consecutivePoor >= 2) {
                $this->createPerformanceInterventionTask($student, $consecutivePoor, $test);
                $this->sendPerformanceAlertToTeacher($student, $test, $consecutivePoor);
            }
        }

        // Check for significant drop in performance
        $performanceDrop = $this->checkPerformanceDrop($student, $percentage);
        if ($performanceDrop > 20) {
            $this->createPerformanceDropAlert($student, $test, $performanceDrop);
        }
    }

    /**
     * Send top performer appreciation
     */
    protected function sendTopPerformerAppreciation(Student $student, Test $test, TestAttempt $attempt, float $percentage, float $percentileRank): bool
    {
        $studentMessage = "🎉 Outstanding performance, {$student->name}! You scored {$percentage}% in {$test->title} and are in the top 10% of your batch! Your hard work is paying off. Keep up the excellent work! 🌟";

        $success = false;
        if ($student->phone) {
            $success = $this->whatsAppService->sendText($student->phone, $studentMessage);
        }

        // Message to parent
        $parentPhone = $student->parent_phone ?? $student->emergency_contact;
        if ($parentPhone) {
            $parentMessage = "🌟 Excellent news! {$student->name} scored {$percentage}% in {$test->title} and is among the top performers in the batch. We're proud of their achievement! 🎊";
            $this->whatsAppService->sendText($parentPhone, $parentMessage);
        }

        return $success;
    }

    /**
     * Create performance intervention task
     */
    protected function createPerformanceInterventionTask(Student $student, int $consecutivePoor, Test $test): CounsellorTask
    {
        return CounsellorTask::create([
            'student_id' => $student->id,
            'task_type' => 'performance_drop',
            'priority' => 'urgent',
            'title' => "Performance intervention needed - {$student->name}",
            'description' => "Student has shown declining performance in {$consecutivePoor} consecutive tests (latest: {$test->title}). Immediate academic intervention required. Schedule counseling session and identify learning gaps.",
            'assigned_to' => $this->getAssignedCounsellor($student),
            'due_date' => now()->addDay(),
            'auto_created' => true,
        ]);
    }

    /**
     * Send performance alert to teacher
     */
    protected function sendPerformanceAlertToTeacher(Student $student, Test $test, int $consecutivePoor): void
    {
        // This would integrate with teacher notification system
        Log::warning('Student performance alert for teacher', [
            'student_id' => $student->id,
            'student_name' => $student->name,
            'test_id' => $test->id,
            'consecutive_poor_results' => $consecutivePoor,
        ]);
    }

    /**
     * Create performance drop alert
     */
    protected function createPerformanceDropAlert(Student $student, Test $test, float $dropPercentage): void
    {
        Log::warning('Significant performance drop detected', [
            'student_id' => $student->id,
            'student_name' => $student->name,
            'test_id' => $test->id,
            'performance_drop' => $dropPercentage,
        ]);
    }

    /**
     * Build test context for automation
     */
    protected function buildTestContext(Test $test, TestAttempt $attempt, Student $student, float $percentage, int $rank, float $percentileRank): array
    {
        $consecutivePoor = $this->getConsecutivePoorResults($student);
        
        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'phone' => $student->phone,
                'parent_phone' => $student->parent_phone ?? $student->emergency_contact,
                'branch_id' => $student->branch_id,
            ],
            'test' => [
                'id' => $test->id,
                'title' => $test->title,
                'total_marks' => $test->total_marks,
            ],
            'result' => [
                'percentage' => $percentage,
                'rank' => $rank,
                'percentile_rank' => $percentileRank,
                'obtained_marks' => $attempt->obtained_marks,
                'total_marks' => $attempt->total_marks,
            ],
            // Trigger conditions
            'status' => 'published',
            'consecutive_poor_results' => $consecutivePoor,
            'percentile_rank' => $percentileRank,
            'branch_id' => $student->branch_id,
        ];
    }

    /**
     * Calculate percentage score
     */
    protected function calculatePercentage(TestAttempt $attempt): float
    {
        if ($attempt->total_marks == 0) {
            return 0;
        }
        
        return round(($attempt->obtained_marks / $attempt->total_marks) * 100, 2);
    }

    /**
     * Calculate rank in the test
     */
    protected function calculateRank(TestAttempt $attempt): int
    {
        return TestAttempt::where('test_id', $attempt->test_id)
            ->where('status', 'completed')
            ->where('obtained_marks', '>', $attempt->obtained_marks)
            ->count() + 1;
    }

    /**
     * Calculate percentile rank
     */
    protected function calculatePercentileRank(TestAttempt $attempt): float
    {
        $totalAttempts = TestAttempt::where('test_id', $attempt->test_id)
            ->where('status', 'completed')
            ->count();

        if ($totalAttempts <= 1) {
            return 100.0;
        }

        $betterPerformers = TestAttempt::where('test_id', $attempt->test_id)
            ->where('status', 'completed')
            ->where('obtained_marks', '>', $attempt->obtained_marks)
            ->count();

        return round((1 - ($betterPerformers / $totalAttempts)) * 100, 2);
    }

    /**
     * Get consecutive poor results count
     */
    protected function getConsecutivePoorResults(Student $student): int
    {
        $recentAttempts = TestAttempt::where('student_id', $student->id)
            ->where('status', 'completed')
            ->orderBy('submitted_at', 'desc')
            ->limit(5)
            ->get();

        $consecutiveCount = 0;
        
        foreach ($recentAttempts as $attempt) {
            $percentage = $this->calculatePercentage($attempt);
            if ($percentage < 50) {
                $consecutiveCount++;
            } else {
                break;
            }
        }

        return $consecutiveCount;
    }

    /**
     * Check for performance drop compared to previous tests
     */
    protected function checkPerformanceDrop(Student $student, float $currentPercentage): float
    {
        $previousAttempts = TestAttempt::where('student_id', $student->id)
            ->where('status', 'completed')
            ->orderBy('submitted_at', 'desc')
            ->skip(1) // Skip current test
            ->limit(3) // Check last 3 tests
            ->get();

        if ($previousAttempts->isEmpty()) {
            return 0;
        }

        $previousAverage = $previousAttempts->avg(function ($attempt) {
            return $this->calculatePercentage($attempt);
        });

        return max(0, $previousAverage - $currentPercentage);
    }

    /**
     * Get grade based on percentage
     */
    protected function getGrade(float $percentage): string
    {
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B+';
        if ($percentage >= 60) return 'B';
        if ($percentage >= 50) return 'C';
        if ($percentage >= 40) return 'D';
        return 'F';
    }

    /**
     * Get performance emoji
     */
    protected function getPerformanceEmoji(float $percentage): string
    {
        if ($percentage >= 90) return '🎉';
        if ($percentage >= 80) return '😊';
        if ($percentage >= 70) return '👍';
        if ($percentage >= 60) return '📚';
        if ($percentage >= 50) return '💪';
        return '📖';
    }

    /**
     * Get encouragement message based on performance
     */
    protected function getEncouragementMessage(float $percentage): string
    {
        if ($percentage >= 90) {
            return "Excellent work! You're performing at the top level. Keep it up! 🌟";
        } elseif ($percentage >= 80) {
            return "Great job! You're doing very well. A little more effort can get you to the top! 💪";
        } elseif ($percentage >= 70) {
            return "Good work! You're on the right track. Keep practicing to improve further! 📈";
        } elseif ($percentage >= 60) {
            return "You're making progress! Focus on your weak areas and you'll see improvement. 📚";
        } elseif ($percentage >= 50) {
            return "Don't give up! With more practice and focus, you can definitely improve. We're here to help! 🤝";
        } else {
            return "Let's work together to improve your performance. Please reach out to your teacher for extra help. 📞";
        }
    }

    /**
     * Get parent message based on performance
     */
    protected function getParentMessage(float $percentage): string
    {
        if ($percentage >= 80) {
            return "Excellent performance! Please continue to encourage and support their studies.";
        } elseif ($percentage >= 60) {
            return "Good progress! A little more practice at home can help improve further.";
        } else {
            return "We recommend additional support. Please consider extra practice sessions or tutoring.";
        }
    }

    /**
     * Get assigned counsellor
     */
    protected function getAssignedCounsellor(Student $student): ?int
    {
        return null; // Will be assigned by system
    }

    /**
     * Get academic automation statistics
     */
    public function getAcademicStats(int $days = 7): array
    {
        $startDate = now()->subDays($days);

        return [
            'results_published' => Test::where('results_published_at', '>=', $startDate)->count(),
            'notifications_sent' => $this->getNotificationsCount($startDate),
            'intervention_tasks' => CounsellorTask::where('created_at', '>=', $startDate)
                ->where('task_type', 'performance_drop')
                ->where('auto_created', true)
                ->count(),
            'top_performers' => $this->getTopPerformersCount($startDate),
            'avg_performance' => $this->getAveragePerformance($days),
        ];
    }

    /**
     * Get notifications count (estimated)
     */
    protected function getNotificationsCount(Carbon $startDate): int
    {
        return TestAttempt::where('updated_at', '>=', $startDate)
            ->where('status', 'completed')
            ->count() * 2; // Student + Parent
    }

    /**
     * Get top performers count (90th percentile)
     */
    protected function getTopPerformersCount(Carbon $startDate): int
    {
        return TestAttempt::where('submitted_at', '>=', $startDate)
            ->where('status', 'completed')
            ->get()
            ->filter(function ($attempt) {
                return $this->calculatePercentileRank($attempt) >= 90;
            })
            ->count();
    }

    /**
     * Get average performance
     */
    protected function getAveragePerformance(int $days): float
    {
        $startDate = now()->subDays($days);
        
        $attempts = TestAttempt::where('submitted_at', '>=', $startDate)
            ->where('status', 'completed')
            ->get();

        if ($attempts->isEmpty()) {
            return 0;
        }

        $totalPercentage = $attempts->sum(function ($attempt) {
            return $this->calculatePercentage($attempt);
        });

        return round($totalPercentage / $attempts->count(), 2);
    }
}