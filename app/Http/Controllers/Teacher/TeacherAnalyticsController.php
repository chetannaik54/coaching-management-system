<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\Batch;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TeacherAnalyticsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->middleware('role:teacher');
    }

    /**
     * Display analytics dashboard
     */
    public function index()
    {
        $teacher = Auth::user();
        
        // Get teacher's batches
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');
        
        // Get basic stats
        $stats = $this->getBasicStats($batchIds);
        
        // Get recent performance data
        $recentPerformance = $this->getRecentPerformance($batchIds);
        
        return view('teacher.analytics.index', compact('stats', 'recentPerformance'));
    }

    /**
     * Get performance trends data
     */
    public function performanceTrends(Request $request)
    {
        $teacher = Auth::user();
        $batchId = $request->get('batch_id');
        
        // Verify teacher owns this batch
        if ($batchId && !Batch::where('id', $batchId)->where('teacher_id', $teacher->id)->exists()) {
            abort(403);
        }
        
        $batchIds = $batchId ? [$batchId] : Batch::where('teacher_id', $teacher->id)->pluck('id');
        
        // Get assignment trends
        $assignmentTrends = $this->getAssignmentTrends($batchIds);
        
        // Get test trends
        $testTrends = $this->getTestTrends($batchIds);
        
        return response()->json([
            'assignments' => $assignmentTrends,
            'tests' => $testTrends
        ]);
    }
    /**
     * Get grade distribution for assignment or test
     */
    public function gradeDistribution(Request $request)
    {
        $teacher = Auth::user();
        $type = $request->get('type'); // 'assignment' or 'test'
        $id = $request->get('id');
        
        if ($type === 'assignment') {
            $assignment = Assignment::find($id);
            if (!$assignment || $assignment->batch->teacher_id !== $teacher->id) {
                abort(403);
            }
            
            $submissions = $assignment->submissions()->where('status', 'graded')->get();
            $maxMarks = $assignment->max_marks;
            
        } elseif ($type === 'test') {
            $test = Test::find($id);
            if (!$test || $test->teacher_id !== $teacher->id) {
                abort(403);
            }
            
            $submissions = $test->attempts()->where('status', 'submitted')->get();
            $maxMarks = $test->total_marks;
        } else {
            abort(400, 'Invalid type');
        }
        
        $distribution = $this->calculateGradeDistribution($submissions, $maxMarks);
        
        return response()->json($distribution);
    }

    /**
     * Get class performance comparison
     */
    public function classComparison()
    {
        $teacher = Auth::user();
        $batches = Batch::where('teacher_id', $teacher->id)->with('students')->get();
        
        $comparison = $batches->map(function($batch) {
            $assignmentAvg = $this->getBatchAssignmentAverage($batch->id);
            $testAvg = $this->getBatchTestAverage($batch->id);
            $attendanceAvg = $this->getBatchAttendanceAverage($batch->id);
            
            return [
                'batch_name' => $batch->name,
                'student_count' => $batch->students->count(),
                'assignment_average' => round($assignmentAvg, 2),
                'test_average' => round($testAvg, 2),
                'attendance_average' => round($attendanceAvg, 2),
                'overall_performance' => round(($assignmentAvg + $testAvg + $attendanceAvg) / 3, 2)
            ];
        });
        
        return response()->json($comparison);
    }

    /**
     * Get student performance details
     */
    public function studentPerformance(Request $request)
    {
        $teacher = Auth::user();
        $batchId = $request->get('batch_id');
        
        // Verify teacher owns this batch
        if (!Batch::where('id', $batchId)->where('teacher_id', $teacher->id)->exists()) {
            abort(403);
        }
        
        $batch = Batch::with('students')->find($batchId);
        
        $studentPerformance = $batch->students->map(function($student) use ($batchId) {
            return [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'assignment_average' => $this->getStudentAssignmentAverage($student->id, $batchId),
                'test_average' => $this->getStudentTestAverage($student->id, $batchId),
                'attendance_percentage' => $this->getStudentAttendancePercentage($student->id, $batchId),
                'total_assignments' => $this->getStudentAssignmentCount($student->id, $batchId),
                'total_tests' => $this->getStudentTestCount($student->id, $batchId)
            ];
        });
        
        return response()->json($studentPerformance);
    }
    // Private helper methods
    
    private function getBasicStats($batchIds)
    {
        return [
            'total_assignments' => Assignment::whereIn('batch_id', $batchIds)->count(),
            'total_tests' => Test::where('teacher_id', Auth::id())->count(),
            'pending_grading' => AssignmentSubmission::whereIn('assignment_id', 
                Assignment::whereIn('batch_id', $batchIds)->pluck('id')
            )->where('status', 'submitted')->count(),
            'total_students' => Batch::whereIn('id', $batchIds)->withCount('students')->get()->sum('students_count'),
            'average_assignment_score' => AssignmentSubmission::whereIn('assignment_id',
                Assignment::whereIn('batch_id', $batchIds)->pluck('id')
            )->where('status', 'graded')->avg('marks_obtained'),
            'average_test_score' => TestAttempt::whereIn('test_id',
                Test::where('teacher_id', Auth::id())->pluck('id')
            )->where('status', 'submitted')->avg('marks_obtained')
        ];
    }
    
    private function getRecentPerformance($batchIds)
    {
        $recentAssignments = Assignment::whereIn('batch_id', $batchIds)
            ->with(['submissions' => function($query) {
                $query->where('status', 'graded');
            }])
            ->orderBy('due_date', 'desc')
            ->limit(5)
            ->get();
            
        return $recentAssignments->map(function($assignment) {
            $submissions = $assignment->submissions;
            return [
                'title' => $assignment->title,
                'due_date' => $assignment->due_date->format('M d'),
                'submissions_count' => $submissions->count(),
                'average_score' => $submissions->avg('marks_obtained'),
                'max_marks' => $assignment->max_marks,
                'percentage' => $assignment->max_marks > 0 ? 
                    round(($submissions->avg('marks_obtained') / $assignment->max_marks) * 100, 2) : 0
            ];
        });
    }
    
    private function getAssignmentTrends($batchIds)
    {
        $assignments = Assignment::whereIn('batch_id', $batchIds)
            ->with('submissions')
            ->where('due_date', '>=', Carbon::now()->subMonths(3))
            ->orderBy('due_date')
            ->get();
            
        return $assignments->map(function($assignment) {
            $gradedSubmissions = $assignment->submissions->where('status', 'graded');
            return [
                'title' => $assignment->title,
                'date' => $assignment->due_date->format('M d'),
                'average_score' => $gradedSubmissions->avg('marks_obtained'),
                'max_marks' => $assignment->max_marks,
                'percentage' => $assignment->max_marks > 0 ? 
                    round(($gradedSubmissions->avg('marks_obtained') / $assignment->max_marks) * 100, 2) : 0,
                'submission_rate' => $assignment->submissions->count()
            ];
        });
    }
    
    private function getTestTrends($batchIds)
    {
        $tests = Test::where('teacher_id', Auth::id())
            ->whereIn('batch_id', $batchIds)
            ->with('attempts')
            ->where('start_time', '>=', Carbon::now()->subMonths(3))
            ->orderBy('start_time')
            ->get();
            
        return $tests->map(function($test) {
            $completedAttempts = $test->attempts->where('status', 'submitted');
            return [
                'title' => $test->title,
                'date' => $test->start_time->format('M d'),
                'average_score' => $completedAttempts->avg('marks_obtained'),
                'max_marks' => $test->total_marks,
                'percentage' => $test->total_marks > 0 ? 
                    round(($completedAttempts->avg('marks_obtained') / $test->total_marks) * 100, 2) : 0,
                'attempt_count' => $completedAttempts->count()
            ];
        });
    }
    private function calculateGradeDistribution($submissions, $maxMarks)
    {
        $distribution = [
            'A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0
        ];
        
        foreach ($submissions as $submission) {
            $percentage = $maxMarks > 0 ? ($submission->marks_obtained / $maxMarks) * 100 : 0;
            
            if ($percentage >= 90) $distribution['A']++;
            elseif ($percentage >= 80) $distribution['B']++;
            elseif ($percentage >= 70) $distribution['C']++;
            elseif ($percentage >= 60) $distribution['D']++;
            else $distribution['F']++;
        }
        
        return $distribution;
    }
    
    private function getBatchAssignmentAverage($batchId)
    {
        return AssignmentSubmission::whereIn('assignment_id',
            Assignment::where('batch_id', $batchId)->pluck('id')
        )->where('status', 'graded')->avg('marks_obtained') ?? 0;
    }
    
    private function getBatchTestAverage($batchId)
    {
        return TestAttempt::whereIn('test_id',
            Test::where('batch_id', $batchId)->pluck('id')
        )->where('status', 'submitted')->avg('marks_obtained') ?? 0;
    }
    
    private function getBatchAttendanceAverage($batchId)
    {
        $totalClasses = Attendance::where('batch_id', $batchId)->distinct('date')->count();
        if ($totalClasses === 0) return 0;
        
        $presentCount = Attendance::where('batch_id', $batchId)
            ->where('status', 'present')->count();
            
        return ($presentCount / $totalClasses) * 100;
    }
    
    private function getStudentAssignmentAverage($studentId, $batchId)
    {
        return AssignmentSubmission::where('student_id', $studentId)
            ->whereIn('assignment_id', Assignment::where('batch_id', $batchId)->pluck('id'))
            ->where('status', 'graded')
            ->avg('marks_obtained') ?? 0;
    }
    
    private function getStudentTestAverage($studentId, $batchId)
    {
        return TestAttempt::where('student_id', $studentId)
            ->whereIn('test_id', Test::where('batch_id', $batchId)->pluck('id'))
            ->where('status', 'submitted')
            ->avg('marks_obtained') ?? 0;
    }
    
    private function getStudentAttendancePercentage($studentId, $batchId)
    {
        $totalClasses = Attendance::where('batch_id', $batchId)
            ->where('student_id', $studentId)->count();
            
        if ($totalClasses === 0) return 0;
        
        $presentClasses = Attendance::where('batch_id', $batchId)
            ->where('student_id', $studentId)
            ->where('status', 'present')
            ->count();
            
        return ($presentClasses / $totalClasses) * 100;
    }
    
    private function getStudentAssignmentCount($studentId, $batchId)
    {
        return AssignmentSubmission::where('student_id', $studentId)
            ->whereIn('assignment_id', Assignment::where('batch_id', $batchId)->pluck('id'))
            ->count();
    }
    
    private function getStudentTestCount($studentId, $batchId)
    {
        return TestAttempt::where('student_id', $studentId)
            ->whereIn('test_id', Test::where('batch_id', $batchId)->pluck('id'))
            ->count();
    }
}