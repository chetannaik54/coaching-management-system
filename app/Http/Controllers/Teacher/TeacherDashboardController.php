<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Doubt;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TeacherDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:teacher']);
    }

    /**
     * Show teacher dashboard
     */
    public function index()
    {
        $teacher = Auth::user();
        $today = Carbon::today();

        // Get batches assigned to this teacher
        $batches = Batch::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->with(['students'])
            ->get();

        $batchIds = $batches->pluck('id');

        // Today's classes
        $todaysClasses = collect();
        foreach ($batches as $batch) {
            $dayName = strtolower($today->format('l'));
            $daysOfWeek = is_string($batch->days_of_week) 
                ? explode(',', $batch->days_of_week) 
                : $batch->days_of_week;
            
            if (in_array($dayName, $daysOfWeek)) {
                $todaysClasses->push($batch);
            }
        }

        // Calculate stats
        $totalBatches = $batches->count();
        $totalStudents = $batches->sum(function($batch) {
            return $batch->students()->count();
        });

        // Pending grading
        $pendingGrading = AssignmentSubmission::whereIn('assignment_id',
            Assignment::whereIn('batch_id', $batchIds)->pluck('id')
        )->where('status', 'submitted')->count();

        // Unanswered doubts
        $unansweredDoubts = Doubt::whereIn('batch_id', $batchIds)
            ->where('status', 'pending')
            ->count();

        // Assignments with pending submissions
        $assignmentsWithPending = Assignment::whereIn('batch_id', $batchIds)
            ->with(['submissions' => function($query) {
                $query->where('status', 'submitted');
            }])
            ->orderBy('due_date', 'desc')
            ->take(10)
            ->get();

        // Recent doubts
        $recentDoubts = Doubt::whereIn('batch_id', $batchIds)
            ->with(['student', 'batch'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // Grading statistics
        $totalSubmissions = AssignmentSubmission::whereIn('assignment_id',
            Assignment::whereIn('batch_id', $batchIds)->pluck('id')
        )->count();

        $gradedCount = AssignmentSubmission::whereIn('assignment_id',
            Assignment::whereIn('batch_id', $batchIds)->pluck('id')
        )->where('status', 'graded')->count();

        return view('teacher.dashboard', compact(
            'batches',
            'todaysClasses',
            'totalBatches',
            'totalStudents',
            'pendingGrading',
            'unansweredDoubts',
            'assignmentsWithPending',
            'recentDoubts',
            'totalSubmissions',
            'gradedCount'
        ));
    }
}
