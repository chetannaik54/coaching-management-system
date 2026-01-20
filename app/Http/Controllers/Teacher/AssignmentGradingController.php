<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AssignmentGradingController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->middleware('role:teacher');
    }

    /**
     * Display a listing of assignments for grading
     */
    public function index()
    {
        $teacher = Auth::user();
        
        // Get batches assigned to this teacher
        $batchIds = Batch::where('teacher_id', $teacher->id)
            ->pluck('id');

        // Get assignments from these batches
        $assignments = Assignment::whereIn('batch_id', $batchIds)
            ->with(['batch', 'submissions' => function($query) {
                $query->where('status', 'submitted');
            }])
            ->orderBy('due_date', 'desc')
            ->paginate(15);

        // Calculate stats
        $stats = [
            'total_assignments' => Assignment::whereIn('batch_id', $batchIds)->count(),
            'pending_grading' => AssignmentSubmission::whereIn('assignment_id', 
                Assignment::whereIn('batch_id', $batchIds)->pluck('id')
            )->where('status', 'submitted')->count(),
            'graded' => AssignmentSubmission::whereIn('assignment_id', 
                Assignment::whereIn('batch_id', $batchIds)->pluck('id')
            )->where('status', 'graded')->count(),
        ];

        return view('teacher.assignments.index', compact('assignments', 'stats'));
    }

    /**
     * Display submissions for a specific assignment
     */
    public function submissions(Assignment $assignment)
    {
        $teacher = Auth::user();
        
        // Verify teacher owns this assignment's batch
        if ($assignment->batch->teacher_id !== $teacher->id) {
            abort(403);
        }

        $submissions = $assignment->submissions()
            ->with(['student', 'gradedBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $stats = [
            'total_submissions' => $assignment->submissions()->count(),
            'pending' => $assignment->submissions()->where('status', 'submitted')->count(),
            'graded' => $assignment->submissions()->where('status', 'graded')->count(),
            'average_marks' => $assignment->submissions()->where('status', 'graded')->avg('marks'),
        ];

        return view('teacher.assignments.submissions', compact('assignment', 'submissions', 'stats'));
    }

    /**
     * Show the grading form for a submission
     */
    public function grade(AssignmentSubmission $submission)
    {
        $teacher = Auth::user();
        
        // Verify teacher owns this assignment's batch
        if ($submission->assignment->batch->teacher_id !== $teacher->id) {
            abort(403);
        }

        $submission->load(['student', 'assignment', 'gradedBy']);

        return view('teacher.assignments.grade', compact('submission'));
    }

    /**
     * Store the grading for a submission
     */
    public function storeGrade(Request $request, AssignmentSubmission $submission)
    {
        $teacher = Auth::user();
        
        // Verify teacher owns this assignment's batch
        if ($submission->assignment->batch->teacher_id !== $teacher->id) {
            abort(403);
        }

        $validated = $request->validate([
            'marks' => 'required|integer|min:0|max:' . $submission->assignment->max_marks,
            'feedback' => 'nullable|string|max:2000',
        ]);

        $submission->update([
            'marks_obtained' => $validated['marks'],
            'feedback' => $validated['feedback'],
            'graded_at' => now(),
            'graded_by' => $teacher->id,
            'status' => 'graded',
        ]);

        return redirect()->route('teacher.assignments.submissions', $submission->assignment)
            ->with('success', 'Assignment graded successfully.');
    }

    /**
     * Update grading for a submission
     */
    public function updateGrade(Request $request, AssignmentSubmission $submission)
    {
        $teacher = Auth::user();
        
        // Verify teacher owns this assignment's batch
        if ($submission->assignment->batch->teacher_id !== $teacher->id) {
            abort(403);
        }

        $validated = $request->validate([
            'marks' => 'required|integer|min:0|max:' . $submission->assignment->max_marks,
            'feedback' => 'nullable|string|max:2000',
        ]);

        $submission->update([
            'marks_obtained' => $validated['marks'],
            'feedback' => $validated['feedback'],
            'graded_at' => now(),
            'graded_by' => $teacher->id,
        ]);

        return redirect()->route('teacher.assignments.submissions', $submission->assignment)
            ->with('success', 'Grade updated successfully.');
    }

    /**
     * Publish grades for an assignment
     */
    public function publishGrades(Request $request, Assignment $assignment)
    {
        $teacher = Auth::user();
        
        // Verify teacher owns this assignment's batch
        if ($assignment->batch->teacher_id !== $teacher->id) {
            abort(403);
        }

        // Mark all graded submissions as published
        $assignment->submissions()
            ->where('status', 'graded')
            ->update(['status' => 'published']);

        return back()->with('success', 'Grades published successfully.');
    }

    /**
     * Get grading statistics
     */
    public function statistics()
    {
        $teacher = Auth::user();
        
        $batchIds = Batch::where('teacher_id', $teacher->id)->pluck('id');
        
        $stats = [
            'total_assignments' => Assignment::whereIn('batch_id', $batchIds)->count(),
            'total_submissions' => AssignmentSubmission::whereIn('assignment_id',
                Assignment::whereIn('batch_id', $batchIds)->pluck('id')
            )->count(),
            'pending_grading' => AssignmentSubmission::whereIn('assignment_id',
                Assignment::whereIn('batch_id', $batchIds)->pluck('id')
            )->where('status', 'submitted')->count(),
            'graded' => AssignmentSubmission::whereIn('assignment_id',
                Assignment::whereIn('batch_id', $batchIds)->pluck('id')
            )->where('status', 'graded')->count(),
            'average_marks' => AssignmentSubmission::whereIn('assignment_id',
                Assignment::whereIn('batch_id', $batchIds)->pluck('id')
            )->where('status', 'graded')->avg('marks_obtained'),
        ];

        return view('teacher.assignments.statistics', compact('stats'));
    }
}
