<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->middleware('role:owner|admin')->except(['index', 'show']);
    }

    /**
     * Display a listing of branches
     */
    public function index()
    {
        $this->authorize('branches.view');

        $branches = Branch::orderBy('name')
            ->paginate(20);

        return view('branches.index', compact('branches'));
    }

    /**
     * Show the form for creating a new branch
     */
    public function create()
    {
        $this->authorize('branches.create');

        return view('branches.create');
    }

    /**
     * Store a newly created branch
     */
    public function store(Request $request)
    {
        $this->authorize('branches.create');

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:branches',
            'address' => 'required|string|max:500',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $branch = Branch::create($validated);

        return redirect()->route('branches.show', $branch)
            ->with('success', 'Branch created successfully.');
    }

    /**
     * Display the specified branch
     */
    public function show(Branch $branch)
    {
        $this->authorize('branches.view');

        $branch->load(['users', 'students', 'batches', 'leads', 'fees']);

        $stats = [
            'total_users' => $branch->users()->count(),
            'total_students' => $branch->students()->count(),
            'total_batches' => $branch->batches()->count(),
            'active_leads' => $branch->leads()->whereIn('status', ['new', 'contacted', 'interested'])->count(),
            'total_fees' => $branch->fees()->sum('amount'),
        ];

        return view('branches.show', compact('branch', 'stats'));
    }

    /**
     * Show the form for editing the specified branch
     */
    public function edit(Branch $branch)
    {
        $this->authorize('branches.edit');

        return view('branches.edit', compact('branch'));
    }

    /**
     * Update the specified branch
     */
    public function update(Request $request, Branch $branch)
    {
        $this->authorize('branches.edit');

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:branches,name,' . $branch->id,
            'address' => 'required|string|max:500',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $branch->update($validated);

        return redirect()->route('branches.show', $branch)
            ->with('success', 'Branch updated successfully.');
    }

    /**
     * Remove the specified branch
     */
    public function destroy(Branch $branch)
    {
        $this->authorize('branches.delete');

        // Check if branch has any users or students
        if ($branch->users()->count() > 0 || $branch->students()->count() > 0) {
            return back()->with('error', 'Cannot delete branch with existing users or students.');
        }

        $branch->delete();

        return redirect()->route('branches.index')
            ->with('success', 'Branch deleted successfully.');
    }
}
