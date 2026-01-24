<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\User;
use App\Models\Branch;
use App\Repositories\TimetableRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BatchController extends Controller
{
    protected $timetableRepository;

    public function __construct(TimetableRepository $timetableRepository)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->timetableRepository = $timetableRepository;
    }

    /**
     * Display a listing of batches
     */
    public function index()
    {
        $this->authorize('batches.view');

        $batches = Batch::with(['teacher', 'branch'])
            ->paginate(20);

        return view('batches.index', compact('batches'));
    }

    /**
     * Show the form for creating a new batch
     */
    public function create()
    {
        $this->authorize('batches.create');

        $teachers = User::role('teacher')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $branches = Branch::where('status', 'active')
            ->orderBy('name')
            ->get();

        $daysOfWeek = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        return view('batches.create', compact('teachers', 'branches', 'daysOfWeek'));
    }

    /**
     * Store a newly created batch
     */
    public function store(Request $request)
    {
        $this->authorize('batches.create');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'branch_id' => 'required|exists:branches,id',
            'teacher_id' => 'nullable|exists:users,id',
            'subject' => 'required|string|max:255',
            'room' => 'nullable|string|max:100',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'days_of_week' => 'required|array|min:1',
            'days_of_week.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'max_students' => 'nullable|integer|min:1',
            'fee_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,inactive',
            'description' => 'nullable|string',
        ]);

        // Check for time conflicts if teacher is assigned
        if ($validated['teacher_id']) {
            $conflicts = $this->timetableRepository->findScheduleConflicts([
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'days_of_week' => $validated['days_of_week'],
            ], null, $validated['teacher_id']);

            if ($conflicts->isNotEmpty()) {
                $conflictMessages = $conflicts->map(function ($batch) {
                    return "'{$batch->name}' on " . implode(', ', $batch->getDaysOfWeekArray()) . 
                           " from {$batch->start_time->format('H:i')} to {$batch->end_time->format('H:i')}";
                })->toArray();

                return back()->withErrors([
                    'teacher_id' => 'Teacher has scheduling conflicts with: ' . implode('; ', $conflictMessages)
                ])->withInput();
            }
        }

        // Check for room conflicts if room is specified
        if ($validated['room']) {
            $roomConflicts = $this->timetableRepository->findScheduleConflicts([
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'days_of_week' => $validated['days_of_week'],
            ], null, null, $validated['room']);

            if ($roomConflicts->isNotEmpty()) {
                $conflictMessages = $roomConflicts->map(function ($batch) {
                    return "'{$batch->name}' on " . implode(', ', $batch->getDaysOfWeekArray()) . 
                           " from {$batch->start_time->format('H:i')} to {$batch->end_time->format('H:i')}";
                })->toArray();

                return back()->withErrors([
                    'room' => 'Room has scheduling conflicts with: ' . implode('; ', $conflictMessages)
                ])->withInput();
            }
        }

        Batch::create([
            'branch_id' => $validated['branch_id'],
            'teacher_id' => $validated['teacher_id'] ?? null,
            'name' => $validated['name'],
            'subject' => $validated['subject'],
            'room' => $validated['room'] ?? null,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'days_of_week' => json_encode($validated['days_of_week']),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'max_students' => $validated['max_students'] ?? null,
            'fee_amount' => $validated['fee_amount'] ?? 0,
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('batches.index')
            ->with('success', 'Batch created successfully');
    }

    /**
     * Display the specified batch
     */
    public function show(Batch $batch)
    {
        $this->authorize('batches.view');

        $batch->load(['teacher', 'branch', 'students', 'enrollments']);

        return view('batches.show', compact('batch'));
    }

    /**
     * Show the form for editing the batch
     */
    public function edit(Batch $batch)
    {
        $this->authorize('batches.edit');

        $teachers = User::role('teacher')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $branches = Branch::where('status', 'active')
            ->orderBy('name')
            ->get();

        $daysOfWeek = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $selectedDays = is_array($batch->days_of_week) ? $batch->days_of_week : json_decode($batch->days_of_week, true);

        return view('batches.edit', compact('batch', 'teachers', 'branches', 'daysOfWeek', 'selectedDays'));
    }

    /**
     * Update the specified batch
     */
    public function update(Request $request, Batch $batch)
    {
        $this->authorize('batches.edit');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'branch_id' => 'required|exists:branches,id',
            'teacher_id' => 'nullable|exists:users,id',
            'subject' => 'required|string|max:255',
            'room' => 'nullable|string|max:100',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'days_of_week' => 'required|array|min:1',
            'days_of_week.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'max_students' => 'nullable|integer|min:1',
            'fee_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,inactive',
            'description' => 'nullable|string',
        ]);

        // Check for time conflicts if teacher is assigned
        if ($validated['teacher_id']) {
            $conflicts = $this->timetableRepository->findScheduleConflicts([
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'days_of_week' => $validated['days_of_week'],
            ], $batch->id, $validated['teacher_id']);

            if ($conflicts->isNotEmpty()) {
                $conflictMessages = $conflicts->map(function ($conflictBatch) {
                    return "'{$conflictBatch->name}' on " . implode(', ', $conflictBatch->getDaysOfWeekArray()) . 
                           " from {$conflictBatch->start_time->format('H:i')} to {$conflictBatch->end_time->format('H:i')}";
                })->toArray();

                return back()->withErrors([
                    'teacher_id' => 'Teacher has scheduling conflicts with: ' . implode('; ', $conflictMessages)
                ])->withInput();
            }
        }

        // Check for room conflicts if room is specified
        if ($validated['room']) {
            $roomConflicts = $this->timetableRepository->findScheduleConflicts([
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'days_of_week' => $validated['days_of_week'],
            ], $batch->id, null, $validated['room']);

            if ($roomConflicts->isNotEmpty()) {
                $conflictMessages = $roomConflicts->map(function ($conflictBatch) {
                    return "'{$conflictBatch->name}' on " . implode(', ', $conflictBatch->getDaysOfWeekArray()) . 
                           " from {$conflictBatch->start_time->format('H:i')} to {$conflictBatch->end_time->format('H:i')}";
                })->toArray();

                return back()->withErrors([
                    'room' => 'Room has scheduling conflicts with: ' . implode('; ', $conflictMessages)
                ])->withInput();
            }
        }

        $batch->update([
            'branch_id' => $validated['branch_id'],
            'teacher_id' => $validated['teacher_id'] ?? null,
            'name' => $validated['name'],
            'subject' => $validated['subject'],
            'room' => $validated['room'] ?? null,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'days_of_week' => json_encode($validated['days_of_week']),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'max_students' => $validated['max_students'] ?? null,
            'fee_amount' => $validated['fee_amount'] ?? 0,
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('batches.show', $batch)
            ->with('success', 'Batch updated successfully');
    }

    /**
     * Remove the specified batch
     */
    public function destroy(Batch $batch)
    {
        $this->authorize('batches.delete');

        $batch->delete();

        return redirect()->route('batches.index')
            ->with('success', 'Batch deleted successfully');
    }

    /**
     * Check for scheduling conflicts (AJAX endpoint)
     */
    public function checkConflicts(Request $request)
    {
        $this->authorize('batches.view');

        $validated = $request->validate([
            'teacher_id' => 'nullable|exists:users,id',
            'room' => 'nullable|string|max:100',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'days_of_week' => 'required|array|min:1',
            'days_of_week.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'exclude_batch_id' => 'nullable|exists:batches,id',
        ]);

        $conflicts = [];

        // Check teacher conflicts
        if ($validated['teacher_id']) {
            $teacherConflicts = $this->timetableRepository->findScheduleConflicts([
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'days_of_week' => $validated['days_of_week'],
            ], $validated['exclude_batch_id'] ?? null, $validated['teacher_id']);

            if ($teacherConflicts->isNotEmpty()) {
                $conflicts['teacher'] = $teacherConflicts->map(function ($batch) {
                    return [
                        'id' => $batch->id,
                        'name' => $batch->name,
                        'subject' => $batch->subject,
                        'days' => implode(', ', $batch->getDaysOfWeekArray()),
                        'time' => $batch->start_time->format('H:i') . ' - ' . $batch->end_time->format('H:i'),
                        'room' => $batch->room,
                    ];
                })->toArray();
            }
        }

        // Check room conflicts
        if ($validated['room']) {
            $roomConflicts = $this->timetableRepository->findScheduleConflicts([
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'days_of_week' => $validated['days_of_week'],
            ], $validated['exclude_batch_id'] ?? null, null, $validated['room']);

            if ($roomConflicts->isNotEmpty()) {
                $conflicts['room'] = $roomConflicts->map(function ($batch) {
                    return [
                        'id' => $batch->id,
                        'name' => $batch->name,
                        'subject' => $batch->subject,
                        'teacher' => $batch->teacher->name ?? 'Unassigned',
                        'days' => implode(', ', $batch->getDaysOfWeekArray()),
                        'time' => $batch->start_time->format('H:i') . ' - ' . $batch->end_time->format('H:i'),
                    ];
                })->toArray();
            }
        }

        return response()->json([
            'has_conflicts' => !empty($conflicts),
            'conflicts' => $conflicts,
        ]);
    }
}
