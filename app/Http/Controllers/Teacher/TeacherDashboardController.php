<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;

class TeacherDashboardController extends Controller
{
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->middleware(['auth', 'role:teacher']);
        $this->dashboardService = $dashboardService;
    }

    /**
     * Show teacher dashboard
     */
    public function index()
    {
        $user = Auth::user();
        
        try {
            $serviceData = $this->dashboardService->getTeacherDashboardData();
            
            // Get additional data needed by the view
            $batches = $user->teachingBatches()->with(['students', 'enrollments'])->get();
            $totalStudents = $batches->sum(function($batch) {
                return $batch->students()->count();
            });
            
            // Get pending grading count
            $pendingGrading = \App\Models\AssignmentSubmission::whereHas('assignment', function($query) use ($user) {
                $query->whereHas('batch', function($batchQuery) use ($user) {
                    $batchQuery->whereHas('teachers', function($teacherQuery) use ($user) {
                        $teacherQuery->where('users.id', $user->id);
                    });
                });
            })->where('status', 'submitted')->count();
            
            // Get assignments with pending submissions
            $assignmentsWithPending = \App\Models\Assignment::whereHas('batch', function($query) use ($user) {
                $query->whereHas('teachers', function($teacherQuery) use ($user) {
                    $teacherQuery->where('users.id', $user->id);
                });
            })->with(['submissions' => function($query) {
                $query->where('status', 'submitted');
            }, 'batch'])->get();
            
            // Get unanswered doubts
            $unansweredDoubts = \App\Models\Doubt::whereHas('batch', function($query) use ($user) {
                $query->whereHas('teachers', function($teacherQuery) use ($user) {
                    $teacherQuery->where('users.id', $user->id);
                });
            })->where('status', 'pending')->count();
            
            // Get recent doubts
            $recentDoubts = \App\Models\Doubt::whereHas('batch', function($query) use ($user) {
                $query->whereHas('teachers', function($teacherQuery) use ($user) {
                    $teacherQuery->where('users.id', $user->id);
                });
            })->with(['student', 'batch'])->latest()->take(10)->get();
            
            // Get today's classes
            $todaysClasses = $batches->filter(function($batch) {
                // This is a simplified check - you might want to implement proper schedule checking
                return true; // For now, show all batches as today's classes
            });
            
            // Calculate grading progress
            $totalSubmissions = \App\Models\AssignmentSubmission::whereHas('assignment', function($query) use ($user) {
                $query->whereHas('batch', function($batchQuery) use ($user) {
                    $batchQuery->whereHas('teachers', function($teacherQuery) use ($user) {
                        $teacherQuery->where('users.id', $user->id);
                    });
                });
            })->count();
            
            $gradedCount = \App\Models\AssignmentSubmission::whereHas('assignment', function($query) use ($user) {
                $query->whereHas('batch', function($batchQuery) use ($user) {
                    $batchQuery->whereHas('teachers', function($teacherQuery) use ($user) {
                        $teacherQuery->where('users.id', $user->id);
                    });
                });
            })->where('status', 'graded')->count();
            
            $data = array_merge($serviceData, [
                'user' => $user,
                'batches' => $batches,
                'totalBatches' => $batches->count(),
                'totalStudents' => $totalStudents,
                'pendingGrading' => $pendingGrading,
                'unansweredDoubts' => $unansweredDoubts,
                'assignmentsWithPending' => $assignmentsWithPending,
                'recentDoubts' => $recentDoubts,
                'todaysClasses' => $todaysClasses,
                'totalSubmissions' => $totalSubmissions,
                'gradedCount' => $gradedCount,
            ]);
            
        } catch (\Exception $e) {
            // If service fails, provide basic data
            $batches = $user->teachingBatches()->with(['students', 'enrollments'])->get();
            
            $data = [
                'user' => $user,
                'batches' => $batches,
                'totalBatches' => $batches->count(),
                'totalStudents' => 0,
                'pendingGrading' => 0,
                'unansweredDoubts' => 0,
                'assignmentsWithPending' => collect(),
                'recentDoubts' => collect(),
                'todaysClasses' => collect(),
                'totalSubmissions' => 0,
                'gradedCount' => 0,
                'my_batches' => $batches,
                'todays_classes' => collect(),
                'attendance_summary' => [
                    'total_classes' => 0,
                    'classes_conducted' => 0,
                    'average_attendance' => 0
                ],
                'pending_doubts' => collect(),
                'recent_assignments' => collect(),
                'student_alerts' => collect()
            ];
        }
        
        return view('teacher.dashboard', $data);
    }
}
