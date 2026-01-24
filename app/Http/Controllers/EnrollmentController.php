<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Batch;
use App\Services\EnrollmentService;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Requests\BulkEnrollmentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnrollmentController extends Controller
{
    protected $enrollmentService;

    public function __construct(EnrollmentService $enrollmentService)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->enrollmentService = $enrollmentService;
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
    public function store(StoreEnrollmentRequest $request)
    {
        $validated = $request->validated();

        $student = Student::findOrFail($validated['student_id']);
        $batch = Batch::findOrFail($validated['batch_id']);

        $result = $this->enrollmentService->enrollStudent($student, $batch, [
            'notes' => $validated['notes'] ?? null
        ]);

        if ($result['success']) {
            return redirect()->route('admin.enrollments.index')
                ->with('success', $result['message']);
        } else {
            return back()->with('error', $result['message']);
        }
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

        return redirect()->route('admin.enrollments.index')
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
     * Show bulk enrollment form
     */
    public function bulkEnrollForm()
    {
        $this->authorize('enrollments.create');

        $students = Student::where('status', 'active')
            ->orderBy('name')
            ->get();

        $batches = Batch::where('status', 'active')
            ->with('teacher')
            ->orderBy('name')
            ->get();

        return view('enrollments.bulk-enroll', compact('students', 'batches'));
    }

    /**
     * Bulk enroll students to a batch
     */
    public function bulkEnroll(BulkEnrollmentRequest $request)
    {
        $validated = $request->validated();

        $batch = Batch::findOrFail($validated['batch_id']);
        $students = Student::whereIn('id', $validated['student_ids'])->get();

        $results = $this->enrollmentService->bulkEnrollStudents($students, $batch);

        $message = "Enrolled {$results['successful']} students.";
        if ($results['skipped'] > 0) {
            $message .= " Skipped {$results['skipped']} (already enrolled).";
        }
        if ($results['capacity_exceeded'] > 0) {
            $message .= " {$results['capacity_exceeded']} students couldn't be enrolled due to capacity limits.";
        }
        if ($results['failed'] > 0) {
            $message .= " {$results['failed']} enrollments failed due to validation errors.";
        }

        return back()->with('success', $message);
    }
}
