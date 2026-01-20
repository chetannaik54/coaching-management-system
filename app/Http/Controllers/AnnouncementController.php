<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Batch;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    /**
     * Display a listing of announcements
     */
    public function index()
    {
        $this->authorize('announcements.view');

        $announcements = Announcement::with(['branch', 'createdBy'])
            ->where('branch_id', auth()->user()->branch_id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('announcements.index', compact('announcements'));
    }

    /**
     * Show the form for creating a new announcement
     */
    public function create()
    {
        $this->authorize('announcements.create');

        $batches = Batch::where('branch_id', auth()->user()->branch_id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('announcements.create', compact('batches'));
    }

    /**
     * Store a newly created announcement
     */
    public function store(Request $request)
    {
        $this->authorize('announcements.create');

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:5000',
            'type' => 'required|in:general,academic,event,urgent',
            'target_batches' => 'nullable|array',
            'target_batches.*' => 'exists:batches,id',
            'expires_at' => 'nullable|date|after:today',
            'status' => 'required|in:active,inactive',
        ]);

        $announcement = Announcement::create([
            'branch_id' => auth()->user()->branch_id,
            'created_by' => auth()->id(),
            'title' => $validated['title'],
            'content' => $validated['content'],
            'type' => $validated['type'],
            'target_batches' => $validated['target_batches'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'status' => $validated['status'],
        ]);

        return redirect()->route('announcements.show', $announcement)
            ->with('success', 'Announcement created successfully.');
    }

    /**
     * Display the specified announcement
     */
    public function show(Announcement $announcement)
    {
        $this->authorize('announcements.view');

        // Check branch scope
        if ($announcement->branch_id !== auth()->user()->branch_id && !auth()->user()->hasRole('owner')) {
            abort(403);
        }

        $announcement->load(['branch', 'createdBy']);

        return view('announcements.show', compact('announcement'));
    }

    /**
     * Show the form for editing the specified announcement
     */
    public function edit(Announcement $announcement)
    {
        $this->authorize('announcements.edit');

        // Check branch scope
        if ($announcement->branch_id !== auth()->user()->branch_id && !auth()->user()->hasRole('owner')) {
            abort(403);
        }

        $batches = Batch::where('branch_id', auth()->user()->branch_id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('announcements.edit', compact('announcement', 'batches'));
    }

    /**
     * Update the specified announcement
     */
    public function update(Request $request, Announcement $announcement)
    {
        $this->authorize('announcements.edit');

        // Check branch scope
        if ($announcement->branch_id !== auth()->user()->branch_id && !auth()->user()->hasRole('owner')) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:5000',
            'type' => 'required|in:general,academic,event,urgent',
            'target_batches' => 'nullable|array',
            'target_batches.*' => 'exists:batches,id',
            'expires_at' => 'nullable|date|after:today',
            'status' => 'required|in:active,inactive',
        ]);

        $announcement->update([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'type' => $validated['type'],
            'target_batches' => $validated['target_batches'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'status' => $validated['status'],
        ]);

        return redirect()->route('announcements.show', $announcement)
            ->with('success', 'Announcement updated successfully.');
    }

    /**
     * Remove the specified announcement
     */
    public function destroy(Announcement $announcement)
    {
        $this->authorize('announcements.delete');

        // Check branch scope
        if ($announcement->branch_id !== auth()->user()->branch_id && !auth()->user()->hasRole('owner')) {
            abort(403);
        }

        $announcement->delete();

        return redirect()->route('announcements.index')
            ->with('success', 'Announcement deleted successfully.');
    }
}
