<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherLeave;
use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TeacherLeaveController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope', 'role:teacher']);
    }

    private function getTeacher()
    {
        return Auth::user();
    }

    // Show leave request page
    public function index()
    {
        $teacher = $this->getTeacher();
        
        $leaves = TeacherLeave::forTeacher($teacher->id)
            ->orderBy('start_date', 'desc')
            ->paginate(10);

        $stats = [
            'pending' => TeacherLeave::forTeacher($teacher->id)->pending()->count(),
            'approved' => TeacherLeave::forTeacher($teacher->id)->approved()->count(),
            'rejected' => TeacherLeave::forTeacher($teacher->id)->rejected()->count(),
        ];

        return view('teacher.leave-request', compact('teacher', 'leaves', 'stats'));
    }

    // Show create leave form
    public function create()
    {
        $teacher = $this->getTeacher();
        
        return view('teacher.leave-create', compact('teacher'));
    }

    // Store leave request
    public function store(Request $request)
    {
        $teacher = $this->getTeacher();

        $validated = $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'required|in:sick,casual,emergency,personal,other',
            'reason' => 'required|string|min:10|max:500',
        ]);

        $leave = TeacherLeave::create([
            'teacher_id' => $teacher->id,
            'branch_id' => $teacher->branch_id,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'type' => $validated['type'],
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()->route('teacher.leave-request.index')
            ->with('success', 'Leave request submitted successfully. Awaiting admin approval.');
    }

    // Show leave details
    public function show(TeacherLeave $leave)
    {
        $teacher = $this->getTeacher();

        // Check authorization
        if ($leave->teacher_id !== $teacher->id) {
            abort(403, 'Unauthorized');
        }

        return view('teacher.leave-show', compact('teacher', 'leave'));
    }

    // Show edit form
    public function edit(TeacherLeave $leave)
    {
        $teacher = $this->getTeacher();

        // Check authorization and status
        if ($leave->teacher_id !== $teacher->id) {
            abort(403, 'Unauthorized');
        }

        if ($leave->status !== 'pending') {
            abort(403, 'Cannot edit approved or rejected leave requests');
        }

        return view('teacher.leave-edit', compact('teacher', 'leave'));
    }

    // Update leave request
    public function update(Request $request, TeacherLeave $leave)
    {
        $teacher = $this->getTeacher();

        // Check authorization and status
        if ($leave->teacher_id !== $teacher->id) {
            abort(403, 'Unauthorized');
        }

        if ($leave->status !== 'pending') {
            abort(403, 'Cannot edit approved or rejected leave requests');
        }

        $validated = $request->validate([
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'required|in:sick,casual,emergency,personal,other',
            'reason' => 'required|string|min:10|max:500',
        ]);

        $leave->update($validated);

        return redirect()->route('teacher.leave-request.show', $leave)
            ->with('success', 'Leave request updated successfully.');
    }

    // Cancel leave request
    public function cancel(TeacherLeave $leave)
    {
        $teacher = $this->getTeacher();

        // Check authorization and status
        if ($leave->teacher_id !== $teacher->id) {
            abort(403, 'Unauthorized');
        }

        if ($leave->status !== 'pending') {
            abort(403, 'Cannot cancel approved or rejected leave requests');
        }

        $leave->delete();

        return redirect()->route('teacher.leave-request.index')
            ->with('success', 'Leave request cancelled successfully.');
    }

    // Get teacher availability
    public function availability()
    {
        $teacher = $this->getTeacher();

        // Get approved leaves
        $approvedLeaves = TeacherLeave::forTeacher($teacher->id)
            ->approved()
            ->get();

        // Get teacher's batches
        $batches = Batch::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->get();

        // Calculate availability
        $availability = [
            'available_days' => 0,
            'on_leave_days' => 0,
            'upcoming_leaves' => [],
            'batches_affected' => [],
        ];

        foreach ($approvedLeaves as $leave) {
            if ($leave->start_date >= now()->toDateString()) {
                $availability['upcoming_leaves'][] = [
                    'start_date' => $leave->start_date->format('Y-m-d'),
                    'end_date' => $leave->end_date->format('Y-m-d'),
                    'type' => $leave->type,
                    'duration' => $leave->duration_in_days,
                ];

                // Find affected batches
                foreach ($batches as $batch) {
                    $daysOfWeek = is_string($batch->days_of_week) 
                        ? explode(',', $batch->days_of_week) 
                        : $batch->days_of_week;

                    $period = \Carbon\CarbonPeriod::create($leave->start_date, $leave->end_date);
                    foreach ($period as $date) {
                        $dayName = strtolower($date->format('l'));
                        if (in_array($dayName, $daysOfWeek)) {
                            $availability['batches_affected'][] = [
                                'batch_id' => $batch->id,
                                'batch_name' => $batch->name,
                                'date' => $date->format('Y-m-d'),
                            ];
                        }
                    }
                }
            }
        }

        return view('teacher.availability', compact('teacher', 'availability', 'approvedLeaves'));
    }
}
