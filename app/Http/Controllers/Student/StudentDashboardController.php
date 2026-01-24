<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->middleware(['auth', 'role:student']);
        $this->dashboardService = $dashboardService;
    }

    /**
     * Show student dashboard
     */
    public function index()
    {
        $user = Auth::user();
        
        // Check if user has an associated student record
        $student = $user->student;
        
        if (!$student) {
            // If no student record found, show the not found view with user info
            return view('dashboard.student-not-found', [
                'user' => $user,
                'email' => $user->email,
                'role' => $user->getRoleNames()->first(),
                'branch' => $user->branch->name ?? 'Main Branch'
            ]);
        }
        
        // Get dashboard data using the service
        try {
            $data = $this->dashboardService->getStudentDashboardData();
            
            // Always ensure student and user are included in the data
            $data['student'] = $student;
            $data['user'] = $user;
            
            // Load the batches relationship if not already loaded
            if (!$student->relationLoaded('batches')) {
                $student->load('batches');
            }
            
            // Enhanced KPI calculations
            $attendancePercentage = $data['attendance_summary']['overall_percentage'] ?? 0;
            $totalSessions = $data['attendance_summary']['total_sessions'] ?? 0;
            $presentSessions = $data['attendance_summary']['present_sessions'] ?? 0;
            
            // Better attendance logic - handle "not started" state
            $attendanceStatus = $this->getEnhancedAttendanceStatus($attendancePercentage, $totalSessions, $presentSessions);
            
            // Calculate sessions needed to reach 75%
            $sessionsNeededFor75 = 0;
            if ($attendancePercentage < 75 && $totalSessions > 0) {
                $requiredPresent = ceil($totalSessions * 0.75);
                $sessionsNeededFor75 = max(0, $requiredPresent - $presentSessions);
            }
            
            // Map service data to enhanced view variables
            $data['nextClass'] = $this->getNextClass($student);
            $data['pendingAssignments'] = collect($data['pending_assignments'] ?? []);
            $data['attendanceStats'] = [
                'percentage' => $attendancePercentage,
                'present' => $presentSessions,
                'total' => $totalSessions,
                'sessions_needed_for_75' => $sessionsNeededFor75,
                'is_eligible' => $attendancePercentage >= 75,
                'status' => $attendanceStatus['status'],
                'display_text' => $attendanceStatus['display_text'],
                'message' => $attendanceStatus['message'],
                'cta' => $attendanceStatus['cta'],
                'has_started' => $totalSessions > 0,
            ];
            
            // Enhanced upcoming deadlines (assignments + tests combined)
            $upcomingTests = $this->getUpcomingTests($student);
            $data['upcomingTests'] = $upcomingTests;
            $data['upcomingDeadlines'] = $this->getUpcomingDeadlines($data['pendingAssignments'], $upcomingTests);
            
            $data['myBatches'] = collect($data['my_batches'] ?? []);
            $data['todaysClasses'] = $this->getTodaysClasses($student);
            $data['announcements'] = $this->getRecentAnnouncements($student);
            
            // Performance trends and streaks with better empty states
            $data['performanceTrend'] = $this->getPerformanceTrend($student);
            $data['learningStreak'] = $this->getLearningStreakData($student);
            $data['openDoubts'] = $this->getOpenDoubts($student);
            $data['nextClassInfo'] = $this->getEnhancedNextClass($student);
            $data['todaysGoal'] = $this->getTodaysGoal($student);
            
        } catch (\Exception $e) {
            // Load the batches relationship for fallback data
            if (!$student->relationLoaded('batches')) {
                $student->load('batches');
            }
            
            // If service fails, provide basic data with all required variables
            $data = [
                'student' => $student,
                'user' => $user,
                'my_batches' => collect($student->batches ?? []),
                'upcoming_classes' => collect(),
                'pending_assignments' => collect(),
                'recent_grades' => collect(),
                'attendance_summary' => [
                    'overall_percentage' => 0,
                    'this_month_percentage' => 0,
                    'total_classes' => 0,
                    'attended_classes' => 0
                ],
                'attendance_alerts' => collect(),
                // Enhanced variables for the view
                'nextClass' => null,
                'pendingAssignments' => collect(),
                'attendanceStats' => [
                    'percentage' => 0,
                    'present' => 0,
                    'total' => 0,
                    'sessions_needed_for_75' => 0,
                    'is_eligible' => false,
                    'status' => 'not_started',
                    'display_text' => 'Not Started',
                    'message' => 'Start attending classes to become eligible',
                    'cta' => 'View Schedule',
                    'has_started' => false,
                ],
                'upcomingTests' => collect(),
                'upcomingDeadlines' => collect(),
                'myBatches' => collect($student->batches ?? []),
                'todaysClasses' => collect(),
                'announcements' => collect(),
                'performanceTrend' => ['trend' => 'no_data', 'message' => 'Complete 1 test to unlock your performance chart', 'cta' => 'Start Practice Test'],
                'learningStreak' => ['days' => 0, 'message' => 'Start your streak today', 'cta' => 'Open Study Materials', 'status' => 'start'],
                'openDoubts' => ['count' => 0, 'avg_response_time' => '0 hrs', 'cta' => 'Ask your first doubt', 'message' => 'No open doubts'],
                'nextClassInfo' => ['has_class' => false, 'message' => 'No classes scheduled', 'cta' => 'Explore Classes'],
                'todaysGoal' => ['message' => 'Study 20 mins today', 'cta' => 'Start Learning'],
            ];
        }
        
        return view('student.dashboard', $data);
    }

    /**
     * Get next class for student
     */
    private function getNextClass($student)
    {
        // Get student's batches with schedules
        $batches = $student->batches()->with('teacher')->get();
        $now = now();
        $nextClass = null;
        $minTimeDiff = null;

        foreach ($batches as $batch) {
            // Simple logic - you can enhance this based on your schedule system
            $today = $now->format('l'); // Day name
            $classTime = \Carbon\Carbon::createFromFormat('H:i:s', $batch->start_time ?? '09:00:00');
            
            if ($classTime->gt($now)) {
                $timeDiff = $classTime->diffInMinutes($now);
                if ($minTimeDiff === null || $timeDiff < $minTimeDiff) {
                    $minTimeDiff = $timeDiff;
                    $nextClass = [
                        'batch' => $batch,
                        'date' => $now,
                        'is_today' => true,
                        'time_until' => $timeDiff,
                    ];
                }
            }
        }

        return $nextClass;
    }

    /**
     * Get enhanced attendance status with better logic
     */
    private function getEnhancedAttendanceStatus($percentage, $totalSessions, $presentSessions)
    {
        // Handle "not started" state
        if ($totalSessions == 0) {
            return [
                'status' => 'not_started',
                'display_text' => 'Not Started',
                'message' => 'Start attending classes to become eligible',
                'cta' => 'View Schedule'
            ];
        }

        // Handle existing sessions
        if ($percentage >= 75) {
            return [
                'status' => 'good',
                'display_text' => $percentage . '%',
                'message' => 'Eligible for exams',
                'cta' => 'View Attendance'
            ];
        } elseif ($percentage >= 60) {
            $needed = ceil($totalSessions * 0.75) - $presentSessions;
            return [
                'status' => 'warning',
                'display_text' => $percentage . '%',
                'message' => "Need {$needed} more sessions for 75%",
                'cta' => 'Improve Attendance'
            ];
        } else {
            $needed = ceil($totalSessions * 0.75) - $presentSessions;
            return [
                'status' => 'critical',
                'display_text' => $percentage . '%',
                'message' => "Need {$needed} more sessions for 75%",
                'cta' => 'Urgent: Attend Classes'
            ];
        }
    }

    /**
     * Get enhanced learning streak data
     */
    private function getLearningStreakData($student)
    {
        $days = 7; // Placeholder - implement based on your activity tracking
        
        if ($days == 0) {
            return [
                'days' => 0,
                'message' => 'Start your streak today',
                'cta' => 'Open Study Materials',
                'status' => 'start'
            ];
        }

        return [
            'days' => $days,
            'message' => "{$days}-day streak!",
            'cta' => 'Keep it up!',
            'status' => 'active'
        ];
    }

    /**
     * Get enhanced next class info
     */
    private function getEnhancedNextClass($student)
    {
        $nextClass = $this->getNextClass($student);
        
        if (!$nextClass) {
            return [
                'has_class' => false,
                'message' => 'No classes scheduled',
                'cta' => 'Explore Classes'
            ];
        }

        return [
            'has_class' => true,
            'class' => $nextClass,
            'message' => "Next: {$nextClass['batch']->name}",
            'cta' => 'Join Class'
        ];
    }

    /**
     * Get today's goal
     */
    private function getTodaysGoal($student)
    {
        // Simple goal system - can be enhanced based on student progress
        return [
            'message' => 'Study 20 mins today',
            'cta' => 'Start Learning',
            'progress' => 0 // 0-100 percentage
        ];
    }

    /**
     * Get performance trend with better empty states
     */
    private function getPerformanceTrend($student)
    {
        // Check if student has any test data
        $hasTestData = false; // Implement based on your test system
        
        if (!$hasTestData) {
            return [
                'trend' => 'no_data',
                'message' => 'Complete 1 test to unlock your performance chart',
                'cta' => 'Start Practice Test'
            ];
        }

        // Simplified trend analysis for existing data
        return [
            'trend' => 'improving',
            'message' => 'Your performance is improving',
            'percentage_change' => '+5%',
            'cta' => 'View Details'
        ];
    }

    /**
     * Get open doubts with better empty states
     */
    private function getOpenDoubts($student)
    {
        $count = 2; // Placeholder - implement based on your doubt system
        
        if ($count == 0) {
            return [
                'count' => 0,
                'avg_response_time' => '0 hrs',
                'message' => 'No open doubts',
                'cta' => 'Ask your first doubt'
            ];
        }

        return [
            'count' => $count,
            'avg_response_time' => '3 hrs',
            'message' => "{$count} open doubts",
            'cta' => 'View Open Doubts'
        ];
    }

    /**
     * Get recent announcements with better empty states
     */
    private function getRecentAnnouncements($student)
    {
        $announcements = collect(); // Placeholder - implement based on your announcement system
        
        if ($announcements->isEmpty()) {
            return collect([
                (object)[
                    'title' => 'Welcome to your dashboard!',
                    'content' => 'Start exploring your courses and assignments to make the most of your learning journey.',
                    'created_at' => now(),
                    'is_placeholder' => true,
                    'cta' => 'Explore Classes'
                ]
            ]);
        }

        return $announcements;
    }

    /**
     * Get upcoming tests
     */
    private function getUpcomingTests($student)
    {
        return collect(); // Placeholder - implement based on your test system
    }

    /**
     * Get combined upcoming deadlines
     */
    private function getUpcomingDeadlines($assignments, $tests)
    {
        $deadlines = collect();
        
        // Add assignments
        foreach ($assignments->take(5) as $assignment) {
            $deadlines->push([
                'type' => 'assignment',
                'title' => $assignment->title,
                'due_date' => $assignment->due_date,
                'batch' => $assignment->batch->name ?? 'Unknown',
                'priority' => $assignment->due_date->diffInDays() <= 2 ? 'high' : 'normal',
            ]);
        }
        
        // Add tests
        foreach ($tests->take(3) as $test) {
            $deadlines->push([
                'type' => 'test',
                'title' => $test->title,
                'due_date' => $test->start_time,
                'batch' => $test->batch->name ?? 'Unknown',
                'priority' => $test->start_time->diffInDays() <= 3 ? 'high' : 'normal',
            ]);
        }
        
        return $deadlines->sortBy('due_date')->take(7);
    }

    /**
     * Get today's classes
     */
    private function getTodaysClasses($student)
    {
        return $student->batches()->with('teacher')->get(); // Simplified
    }
}
