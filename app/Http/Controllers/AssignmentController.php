<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AssignmentController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    /**
     * Display a listing of assignments
     */
    public function index()
    {
        $this->authorize('assignments.view');

        $assignments = Assignment::with(['batch', 'teacher'])
            ->paginate(20);

        return view('assignments.index', compact('assignments'));
    }

    /**
     * Show the form for creating a new assignment
     */
    public function create()
    {
        $this->authorize('assignments.create');

        $batches = Batch::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('assignments.create', compact('batches'));
    }

    /**
     * Store a newly created assignment
     */
    public function store(Request $request)
    {
        $this->authorize('assignments.create');

        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'due_date' => 'required|date|after:today',
            'max_marks' => 'nullable|integer|min:1',
            'status' => 'required|in:draft,published,closed',
        ]);

        $assignment = Assignment::create([
            'batch_id' => $validated['batch_id'],
            'teacher_id' => Auth::id(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'due_date' => $validated['due_date'],
            'max_marks' => $validated['max_marks'] ?? 100,
            'status' => $validated['status'],
            'attachments' => [],
        ]);

        // Handle file uploads if any
        if ($request->hasFile('attachments')) {
            $attachments = [];
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('assignments', 'public');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                ];
            }
            $assignment->update(['attachments' => $attachments]);
        }

        return redirect()->route('assignments.show', $assignment)
            ->with('success', 'Assignment created successfully');
    }

    /**
     * Display the specified assignment
     */
    public function show(Assignment $assignment)
    {
        $this->authorize('assignments.view');

        $assignment->load(['batch', 'teacher', 'submissions']);

        return view('assignments.show', compact('assignment'));
    }

    /**
     * Show the form for editing the assignment
     */
    public function edit(Assignment $assignment)
    {
        $this->authorize('assignments.edit');

        $batches = Batch::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('assignments.edit', compact('assignment', 'batches'));
    }

    /**
     * Update the specified assignment
     */
    public function update(Request $request, Assignment $assignment)
    {
        $this->authorize('assignments.edit');

        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'due_date' => 'required|date|after:today',
            'max_marks' => 'nullable|integer|min:1',
            'status' => 'required|in:draft,published,closed',
        ]);

        $assignment->update([
            'batch_id' => $validated['batch_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'due_date' => $validated['due_date'],
            'max_marks' => $validated['max_marks'] ?? 100,
            'status' => $validated['status'],
        ]);

        // Handle file uploads if any
        if ($request->hasFile('attachments')) {
            $attachments = $assignment->attachments ?? [];
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('assignments', 'public');
                $attachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $path,
                ];
            }
            $assignment->update(['attachments' => $attachments]);
        }

        return redirect()->route('assignments.show', $assignment)
            ->with('success', 'Assignment updated successfully');
    }

    /**
     * Remove the specified assignment
     */
    public function destroy(Assignment $assignment)
    {
        $this->authorize('assignments.delete');

        $assignment->delete();

        return redirect()->route('assignments.index')
            ->with('success', 'Assignment deleted successfully');
    }
}
