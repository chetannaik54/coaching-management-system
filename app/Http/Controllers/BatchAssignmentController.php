<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BatchAssignmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    /**
     * Show batch assignment page
     */
    public function index()
    {
        $this->authorize('batches.edit');

        $batches = Batch::with('teacher')
            ->orderBy('name')
            ->paginate(20);

        return view('batch-assignments.index', compact('batches'));
    }

    /**
     * Show assign teacher form
     */
    public function edit(Batch $batch)
    {
        $this->authorize('batches.edit');

        $teachers = User::role('teacher')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('batch-assignments.edit', compact('batch', 'teachers'));
    }

    /**
     * Assign teacher to batch
     */
    public function update(Request $request, Batch $batch)
    {
        $this->authorize('batches.edit');

        $validated = $request->validate([
            'teacher_id' => 'required|exists:users,id',
        ]);

        // Verify teacher has teacher role
        $teacher = User::find($validated['teacher_id']);
        if (!$teacher->hasRole('teacher')) {
            return back()->with('error', 'Selected user is not a teacher');
        }

        $batch->update(['teacher_id' => $validated['teacher_id']]);

        return redirect()->route('batch-assignments.index')
            ->with('success', 'Teacher assigned to batch successfully');
    }

    /**
     * Unassign teacher from batch
     */
    public function destroy(Batch $batch)
    {
        $this->authorize('batches.edit');

        $batch->update(['teacher_id' => null]);

        return back()->with('success', 'Teacher unassigned from batch');
    }

    /**
     * Show teacher's batches
     */
    public function teacherBatches(User $teacher)
    {
        $this->authorize('batches.view');

        if (!$teacher->hasRole('teacher')) {
            abort(404);
        }

        $batches = Batch::where('teacher_id', $teacher->id)
            ->with('students')
            ->orderBy('name')
            ->paginate(20);

        return view('batch-assignments.teacher-batches', compact('teacher', 'batches'));
    }
}
