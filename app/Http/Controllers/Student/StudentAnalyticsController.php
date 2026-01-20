<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\Student;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class StudentAnalyticsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->middleware('role:student');
    }

    private function getStudent()
    {
        return Student::where('email', Auth::user()->email)->first();
    }

    /**
     * Display student analytics dashboard
     */
    public function index()
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        // Get basic performance stats
        $stats = $this->getPerformanceStats($student);
        
        // Get recent activity
        $recentActivity = $this->getRecentActivity($student);
        
        return view('student.analytics.index', compact('stats', 'recentActivity'));
    }

    /**
     * Get performance trends over time
     */
    public function performanceTrends()
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        // Get assignment performance over time
        $assignmentTrends = $this->getAssignmentTrends($student);
        
        // Get test performance over time
        $testTrends = $this->getTestTrends($student);
        
        return response()->json([
            'assignments' => $assignmentTrends,
            'tests' => $testTrends
        ]);
    }

    /**
     * Get subject-wise performance breakdown
     */
    public function subjectPerformance()
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        $batchIds = $student->batches()->pluck('batches.id');
        
        // Group by batch (as subject proxy)
        $subjectPerformance = $student->batches->map(function($batch) use ($student) {
            $assignmentAvg = $this->getSubjectAssignmentAverage($student->id, $batch->id);
            $testAvg = $this->getSubjectTestAverage($student->id, $batch->id);
            $attendancePercentage = $this->getSubjectAttendancePercentage($student->id, $batch->id);
            
            return [
                'subject' => $batch->name,
                'assignment_average' => round($assignmentAvg, 2),
                'test_average' => round($testAvg, 2),
                'attendance_percentage' => round($attendancePercentage, 2),
                'overall_performance' => round(($assignmentAvg + $testAvg) / 2, 2)
            ];
        });
        
        return response()->json($subjectPerformance);
    }
    /**
     * Get attendance analytics
     */
    public function attendanceAnalytics()
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        $batchIds = $student->batches()->pluck('batches.id');
        
        // Get monthly attendance data
        $monthlyAttendance = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthName = $month->format('M Y');
            
            $totalClasses = Attendance::whereIn('batch_id', $batchIds)
                ->where('student_id', $student->id)
                ->whereYear('date', $month->year)
                ->whereMonth('date', $month->month)
                ->count();
                
            $presentClasses = Attendance::whereIn('batch_id', $batchIds)
                ->where('student_id', $student->id)
                ->where('status', 'present')
                ->whereYear('date', $month->year)
                ->whereMonth('date', $month->month)
                ->count();
                
            $percentage = $totalClasses > 0 ? ($presentClasses / $totalClasses) * 100 : 0;
            
            $monthlyAttendance[] = [
                'month' => $monthName,
                'percentage' => round($percentage, 2),
                'present' => $presentClasses,
                'total' => $totalClasses
            ];
        }
        
        return response()->json($monthlyAttendance);
    }

    /**
     * Get improvement suggestions
     */
    public function improvementSuggestions()
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        $suggestions = [];
        
        // Check assignment performance
        $assignmentAvg = $this->getOverallAssignmentAverage($student);
        if ($assignmentAvg < 70) {
            $suggestions[] = [
                'type' => 'assignments',
                'message' => 'Your assignment average is below 70%. Consider spending more time on assignments and asking for help when needed.',
                'priority' => 'high'
            ];
        }
        
        // Check test performance
        $testAvg = $this->getOverallTestAverage($student);
        if ($testAvg < 70) {
            $suggestions[] = [
                'type' => 'tests',
                'message' => 'Your test average is below 70%. Regular practice and revision can help improve your test scores.',
                'priority' => 'high'
            ];
        }
        
        // Check attendance
        $attendancePercentage = $this->getOverallAttendancePercentage($student);
        if ($attendancePercentage < 80) {
            $suggestions[] = [
                'type' => 'attendance',
                'message' => 'Your attendance is below 80%. Regular attendance is crucial for academic success.',
                'priority' => 'medium'
            ];
        }
        
        // Check submission timeliness
        $lateSubmissions = $this->getLateSubmissionCount($student);
        if ($lateSubmissions > 2) {
            $suggestions[] = [
                'type' => 'timeliness',
                'message' => 'You have multiple late submissions. Try to plan your work better to meet deadlines.',
                'priority' => 'medium'
            ];
        }
        
        return response()->json($suggestions);
    }

    /**
     * Get goal tracking data
     */
    public function goalTracking()
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        // For now, we'll create some basic goals based on current performance
        $currentAssignmentAvg = $this->getOverallAssignmentAverage($student);
        $currentTestAvg = $this->getOverallTestAverage($student);
        $currentAttendance = $this->getOverallAttendancePercentage($student);
        
        $goals = [
            [
                'title' => 'Assignment Performance',
                'current' => round($currentAssignmentAvg, 2),
                'target' => max(85, $currentAssignmentAvg + 10),
                'progress' => min(100, ($currentAssignmentAvg / max(85, $currentAssignmentAvg + 10)) * 100)
            ],
            [
                'title' => 'Test Performance',
                'current' => round($currentTestAvg, 2),
                'target' => max(85, $currentTestAvg + 10),
                'progress' => min(100, ($currentTestAvg / max(85, $currentTestAvg + 10)) * 100)
            ],
            [
                'title' => 'Attendance',
                'current' => round($currentAttendance, 2),
                'target' => 95,
                'progress' => min(100, ($currentAttendance / 95) * 100)
            ]
        ];
        
        return response()->json($goals);
    }
    // Private helper methods
    
    private function getPerformanceStats($student)
    {
        return [
            'assignment_average' => round($this->getOverallAssignmentAverage($student), 2),
            'test_average' => round($this->getOverallTestAverage($student), 2),
            'attendance_percentage' => round($this->getOverallAttendancePercentage($student), 2),
            'total_assignments' => $this->getTotalAssignmentCount($student),
            'total_tests' => $this->getTotalTestCount($student),
            'pending_assignments' => $this->getPendingAssignmentCount($student),
            'upcoming_tests' => $this->getUpcomingTestCount($student),
            'overall_grade' => $this->calculateOverallGrade($student)
        ];
    }
    
    private function getRecentActivity($student)
    {
        $recentSubmissions = AssignmentSubmission::where('student_id', $student->id)
            ->with('assignment')
            ->orderBy('submitted_at', 'desc')
            ->limit(5)
            ->get();
            
        $recentTests = TestAttempt::where('student_id', $student->id)
            ->with('test')
            ->orderBy('submitted_at', 'desc')
            ->limit(5)
            ->get();
            
        $activity = [];
        
        foreach ($recentSubmissions as $submission) {
            $activity[] = [
                'type' => 'assignment',
                'title' => $submission->assignment->title,
                'date' => $submission->submitted_at->format('M d, Y'),
                'score' => $submission->marks_obtained,
                'max_score' => $submission->assignment->max_marks,
                'status' => $submission->status
            ];
        }
        
        foreach ($recentTests as $attempt) {
            $activity[] = [
                'type' => 'test',
                'title' => $attempt->test->title,
                'date' => $attempt->submitted_at->format('M d, Y'),
                'score' => $attempt->marks_obtained,
                'max_score' => $attempt->test->total_marks,
                'status' => $attempt->status
            ];
        }
        
        // Sort by date
        usort($activity, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
        
        return array_slice($activity, 0, 10);
    }
    
    private function getAssignmentTrends($student)
    {
        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->with('assignment')
            ->where('submitted_at', '>=', Carbon::now()->subMonths(3))
            ->where('status', 'graded')
            ->orderBy('submitted_at')
            ->get();
            
        return $submissions->map(function($submission) {
            $percentage = $submission->assignment->max_marks > 0 ? 
                ($submission->marks_obtained / $submission->assignment->max_marks) * 100 : 0;
                
            return [
                'title' => $submission->assignment->title,
                'date' => $submission->submitted_at->format('M d'),
                'score' => $submission->marks_obtained,
                'max_score' => $submission->assignment->max_marks,
                'percentage' => round($percentage, 2)
            ];
        });
    }
    
    private function getTestTrends($student)
    {
        $attempts = TestAttempt::where('student_id', $student->id)
            ->with('test')
            ->where('submitted_at', '>=', Carbon::now()->subMonths(3))
            ->where('status', 'submitted')
            ->orderBy('submitted_at')
            ->get();
            
        return $attempts->map(function($attempt) {
            $percentage = $attempt->test->total_marks > 0 ? 
                ($attempt->marks_obtained / $attempt->test->total_marks) * 100 : 0;
                
            return [
                'title' => $attempt->test->title,
                'date' => $attempt->submitted_at->format('M d'),
                'score' => $attempt->marks_obtained,
                'max_score' => $attempt->test->total_marks,
                'percentage' => round($percentage, 2)
            ];
        });
    }
    private function getOverallAssignmentAverage($student)
    {
        return AssignmentSubmission::where('student_id', $student->id)
            ->where('status', 'graded')
            ->avg('marks_obtained') ?? 0;
    }
    
    private function getOverallTestAverage($student)
    {
        return TestAttempt::where('student_id', $student->id)
            ->where('status', 'submitted')
            ->avg('marks_obtained') ?? 0;
    }
    
    private function getOverallAttendancePercentage($student)
    {
        $batchIds = $student->batches()->pluck('batches.id');
        
        $totalClasses = Attendance::whereIn('batch_id', $batchIds)
            ->where('student_id', $student->id)
            ->count();
            
        if ($totalClasses === 0) return 0;
        
        $presentClasses = Attendance::whereIn('batch_id', $batchIds)
            ->where('student_id', $student->id)
            ->where('status', 'present')
            ->count();
            
        return ($presentClasses / $totalClasses) * 100;
    }
    
    private function getTotalAssignmentCount($student)
    {
        return AssignmentSubmission::where('student_id', $student->id)->count();
    }
    
    private function getTotalTestCount($student)
    {
        return TestAttempt::where('student_id', $student->id)->count();
    }
    
    private function getPendingAssignmentCount($student)
    {
        $batchIds = $student->batches()->pluck('batches.id');
        
        $assignmentIds = Assignment::whereIn('batch_id', $batchIds)
            ->where('due_date', '>', Carbon::now())
            ->pluck('id');
            
        $submittedIds = AssignmentSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $assignmentIds)
            ->pluck('assignment_id');
            
        return $assignmentIds->diff($submittedIds)->count();
    }
    
    private function getUpcomingTestCount($student)
    {
        $batchIds = $student->batches()->pluck('batches.id');
        
        return Test::whereIn('batch_id', $batchIds)
            ->where('start_time', '>', Carbon::now())
            ->where('status', 'published')
            ->count();
    }
    
    private function calculateOverallGrade($student)
    {
        $assignmentAvg = $this->getOverallAssignmentAverage($student);
        $testAvg = $this->getOverallTestAverage($student);
        $attendancePercentage = $this->getOverallAttendancePercentage($student);
        
        // Weighted average: 40% assignments, 50% tests, 10% attendance
        $overall = ($assignmentAvg * 0.4) + ($testAvg * 0.5) + ($attendancePercentage * 0.1);
        
        if ($overall >= 90) return 'A';
        elseif ($overall >= 80) return 'B';
        elseif ($overall >= 70) return 'C';
        elseif ($overall >= 60) return 'D';
        else return 'F';
    }
    
    private function getSubjectAssignmentAverage($studentId, $batchId)
    {
        return AssignmentSubmission::where('student_id', $studentId)
            ->whereIn('assignment_id', Assignment::where('batch_id', $batchId)->pluck('id'))
            ->where('status', 'graded')
            ->avg('marks_obtained') ?? 0;
    }
    
    private function getSubjectTestAverage($studentId, $batchId)
    {
        return TestAttempt::where('student_id', $studentId)
            ->whereIn('test_id', Test::where('batch_id', $batchId)->pluck('id'))
            ->where('status', 'submitted')
            ->avg('marks_obtained') ?? 0;
    }
    
    private function getSubjectAttendancePercentage($studentId, $batchId)
    {
        $totalClasses = Attendance::where('batch_id', $batchId)
            ->where('student_id', $studentId)
            ->count();
            
        if ($totalClasses === 0) return 0;
        
        $presentClasses = Attendance::where('batch_id', $batchId)
            ->where('student_id', $studentId)
            ->where('status', 'present')
            ->count();
            
        return ($presentClasses / $totalClasses) * 100;
    }
    
    private function getLateSubmissionCount($student)
    {
        return AssignmentSubmission::where('student_id', $student->id)
            ->where('status', 'late')
            ->count();
    }
}