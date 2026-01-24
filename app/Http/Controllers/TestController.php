<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TestController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    /**
     * Display a listing of tests
     */
    public function index()
    {
        $this->authorize('viewAny', Test::class);

        $query = Test::with(['batch', 'teacher']);
        
        // Apply branch scope for non-owners
        if (!auth()->user()->hasRole('owner')) {
            $query->whereHas('batch', function ($q) {
                $q->where('branch_id', auth()->user()->branch_id);
            });
        }

        $tests = $query->paginate(20);

        return view('tests.index', compact('tests'));
    }

    /**
     * Show the form for creating a new test
     */
    public function create()
    {
        $this->authorize('create', Test::class);

        $batchesQuery = Batch::where('status', 'active');
        
        // Apply branch scope for non-owners
        if (!auth()->user()->hasRole('owner')) {
            $batchesQuery->where('branch_id', auth()->user()->branch_id);
        }

        $batches = $batchesQuery->orderBy('name')->get();
        $testTypes = ['quiz', 'midterm', 'final', 'practice'];

        return view('tests.create', compact('batches', 'testTypes'));
    }

    /**
     * Store a newly created test
     */
    public function store(Request $request)
    {
        $this->authorize('create', Test::class);

        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'start_time' => 'required|date_format:Y-m-d H:i',
            'end_time' => 'required|date_format:Y-m-d H:i|after:start_time',
            'duration_minutes' => 'required|integer|min:1',
            'total_marks' => 'required|integer|min:1',
            'type' => 'required|in:quiz,midterm,final,practice',
            'status' => 'required|in:draft,published,closed',
        ]);

        // Verify batch access for non-owners
        if (!auth()->user()->hasRole('owner')) {
            $batch = Batch::findOrFail($validated['batch_id']);
            if ($batch->branch_id !== auth()->user()->branch_id) {
                abort(403, 'Unauthorized access to this batch.');
            }
        }

        Test::create([
            'batch_id' => $validated['batch_id'],
            'teacher_id' => Auth::id(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'duration_minutes' => $validated['duration_minutes'],
            'total_marks' => $validated['total_marks'],
            'type' => $validated['type'],
            'status' => $validated['status'],
            'questions' => [],
        ]);

        return redirect()->route('tests.index')
            ->with('success', 'Test created successfully');
    }

    /**
     * Display the specified test
     */
    public function show(Test $test)
    {
        $this->authorize('view', $test);

        $test->load(['batch', 'teacher', 'attempts']);

        return view('tests.show', compact('test'));
    }

    /**
     * Show the form for editing the test
     */
    public function edit(Test $test)
    {
        $this->authorize('update', $test);

        $batchesQuery = Batch::where('status', 'active');
        
        // Apply branch scope for non-owners
        if (!auth()->user()->hasRole('owner')) {
            $batchesQuery->where('branch_id', auth()->user()->branch_id);
        }

        $batches = $batchesQuery->orderBy('name')->get();
        $testTypes = ['quiz', 'midterm', 'final', 'practice'];

        return view('tests.edit', compact('test', 'batches', 'testTypes'));
    }

    /**
     * Update the specified test
     */
    public function update(Request $request, Test $test)
    {
        $this->authorize('update', $test);

        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'start_time' => 'required|date_format:Y-m-d H:i',
            'end_time' => 'required|date_format:Y-m-d H:i|after:start_time',
            'duration_minutes' => 'required|integer|min:1',
            'total_marks' => 'required|integer|min:1',
            'type' => 'required|in:quiz,midterm,final,practice',
            'status' => 'required|in:draft,published,closed',
        ]);

        // Verify batch access for non-owners
        if (!auth()->user()->hasRole('owner')) {
            $batch = Batch::findOrFail($validated['batch_id']);
            if ($batch->branch_id !== auth()->user()->branch_id) {
                abort(403, 'Unauthorized access to this batch.');
            }
        }

        $test->update([
            'batch_id' => $validated['batch_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'duration_minutes' => $validated['duration_minutes'],
            'total_marks' => $validated['total_marks'],
            'type' => $validated['type'],
            'status' => $validated['status'],
        ]);

        return redirect()->route('tests.show', $test)
            ->with('success', 'Test updated successfully');
    }

    /**
     * Remove the specified test
     */
    public function destroy(Test $test)
    {
        $this->authorize('delete', $test);

        $test->delete();

        return redirect()->route('tests.index')
            ->with('success', 'Test deleted successfully');
    }
}
