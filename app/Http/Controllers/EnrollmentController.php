<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnrollmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    /**
     * Show enrollment management page
     */
    public function index()
    {
        $this->authorize('enrollments.view');

        $enrollments = Enrollment::with(['student', 'batch'])
            ->paginate(20);

        return view('enrollments.index', compact('enrollments'));
    }

    /**
     * Show create enrollment form
     */
    public function create()
    {
        $this->authorize('enrollments.create');

        $students = Student::where('status', 'active')
            ->orderBy('name')
            ->get();

        $batches = Batch::where('status', 'active')
            ->with('teacher')
            ->orderBy('name')
            ->get();

        return view('enrollments.create', compact('students', 'batches'));
    }

    /**
     * Store new enrollment
     */
    public function store(Request $request)
    {
        $this->authorize('enrollments.create');

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'batch_id' => 'required|exists:batches,id',
            'notes' => 'nullable|string',
        ]);

        // Check if already enrolled
        $existing = Enrollment::where('student_id', $validated['student_id'])
            ->where('batch_id', $validated['batch_id'])
            ->where('status', 'active')
            ->first();

        if ($existing) {
            return back()->with('error', 'Student is already enrolled in this batch');
        }

        // Check batch capacity
        $batch = Batch::find($validated['batch_id']);
        $enrolledCount = $batch->enrollments()
            ->where('status', 'active')
            ->count();

        if ($batch->max_students && $enrolledCount >= $batch->max_students) {
            return back()->with('error', 'Batch is at full capacity');
        }

        Enrollment::create([
            'student_id' => $validated['student_id'],
            'batch_id' => $validated['batch_id'],
            'enrolled_at' => now()->toDateString(),
            'status' => 'active',
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('enrollments.index')
            ->with('success', 'Student enrolled successfully');
    }

    /**
     * Show enrollment details
     */
    public function show(Enrollment $enrollment)
    {
        $this->authorize('enrollments.view');

        return view('enrollments.show', compact('enrollment'));
    }

    /**
     * Show edit form
     */
    public function edit(Enrollment $enrollment)
    {
        $this->authorize('enrollments.edit');

        $statuses = ['active', 'completed', 'dropped', 'transferred'];

        return view('enrollments.edit', compact('enrollment', 'statuses'));
    }

    /**
     * Update enrollment
     */
    public function update(Request $request, Enrollment $enrollment)
    {
        $this->authorize('enrollments.edit');

        $validated = $request->validate([
            'status' => 'required|in:active,completed,dropped,transferred',
            'completed_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $enrollment->update($validated);

        return redirect()->route('enrollments.index')
            ->with('success', 'Enrollment updated successfully');
    }

    /**
     * Delete enrollment
     */
    public function destroy(Enrollment $enrollment)
    {
        $this->authorize('enrollments.delete');

        $enrollment->delete();

        return back()->with('success', 'Enrollment deleted successfully');
    }

    /**
     * Bulk enroll students to a batch
     */
    public function bulkEnroll(Request $request)
    {
        $this->authorize('enrollments.create');

        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:students,id',
        ]);

        $batch = Batch::find($validated['batch_id']);
        $enrolled = 0;
        $skipped = 0;

        foreach ($validated['student_ids'] as $studentId) {
            $existing = Enrollment::where('student_id', $studentId)
                ->where('batch_id', $validated['batch_id'])
                ->where('status', 'active')
                ->first();

            if ($existing) {
                $skipped++;
                continue;
            }

            Enrollment::create([
                'student_id' => $studentId,
                'batch_id' => $validated['batch_id'],
                'enrolled_at' => now()->toDateString(),
                'status' => 'active',
            ]);

            $enrolled++;
        }

        return back()->with('success', "Enrolled $enrolled students. Skipped $skipped (already enrolled).");
    }
}
