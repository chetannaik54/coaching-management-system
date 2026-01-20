<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    /**
     * Display a listing of leads
     */
    public function index()
    {
        $this->authorize('leads.view');

        $leads = Lead::with(['branch', 'assignedTo', 'convertedStudent'])
            ->where('branch_id', auth()->user()->branch_id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $stats = [
            'total_leads' => Lead::where('branch_id', auth()->user()->branch_id)->count(),
            'new_leads' => Lead::where('branch_id', auth()->user()->branch_id)->where('status', 'new')->count(),
            'converted' => Lead::where('branch_id', auth()->user()->branch_id)->where('status', 'converted')->count(),
            'lost' => Lead::where('branch_id', auth()->user()->branch_id)->where('status', 'lost')->count(),
        ];

        return view('leads.index', compact('leads', 'stats'));
    }

    /**
     * Show the form for creating a new lead
     */
    public function create()
    {
        $this->authorize('leads.create');

        $staff = User::where('branch_id', auth()->user()->branch_id)
            ->whereHas('roles', function ($query) {
                $query->whereIn('name', ['admin', 'teacher']);
            })
            ->orderBy('name')
            ->get();

        return view('leads.create', compact('staff'));
    }

    /**
     * Store a newly created lead
     */
    public function store(Request $request)
    {
        $this->authorize('leads.create');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'source' => 'required|in:website,referral,social_media,walk_in,call,other',
            'interested_program' => 'nullable|string|max:255',
            'status' => 'required|in:new,contacted,interested,converted,lost',
            'follow_up_notes' => 'nullable|string|max:1000',
            'assigned_to' => 'nullable|exists:users,id',
            'next_follow_up_at' => 'nullable|date|after:today',
        ]);

        $lead = Lead::create([
            'branch_id' => auth()->user()->branch_id,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'source' => $validated['source'],
            'interested_program' => $validated['interested_program'],
            'status' => $validated['status'],
            'follow_up_notes' => $validated['follow_up_notes'],
            'assigned_to' => $validated['assigned_to'],
            'next_follow_up_at' => $validated['next_follow_up_at'],
            'last_contacted_at' => now(),
        ]);

        return redirect()->route('leads.show', $lead)
            ->with('success', 'Lead created successfully.');
    }

    /**
     * Display the specified lead
     */
    public function show(Lead $lead)
    {
        $this->authorize('leads.view');

        $lead->load(['branch', 'assignedTo', 'convertedStudent']);

        return view('leads.show', compact('lead'));
    }

    /**
     * Show the form for editing the specified lead
     */
    public function edit(Lead $lead)
    {
        $this->authorize('leads.edit');

        $staff = User::where('branch_id', auth()->user()->branch_id)
            ->whereHas('roles', function ($query) {
                $query->whereIn('name', ['admin', 'teacher']);
            })
            ->orderBy('name')
            ->get();

        return view('leads.edit', compact('lead', 'staff'));
    }

    /**
     * Update the specified lead
     */
    public function update(Request $request, Lead $lead)
    {
        $this->authorize('leads.edit');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'source' => 'required|in:website,referral,social_media,walk_in,call,other',
            'interested_program' => 'nullable|string|max:255',
            'status' => 'required|in:new,contacted,interested,converted,lost',
            'follow_up_notes' => 'nullable|string|max:1000',
            'assigned_to' => 'nullable|exists:users,id',
            'next_follow_up_at' => 'nullable|date|after:today',
        ]);

        $lead->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'source' => $validated['source'],
            'interested_program' => $validated['interested_program'],
            'status' => $validated['status'],
            'follow_up_notes' => $validated['follow_up_notes'],
            'assigned_to' => $validated['assigned_to'],
            'next_follow_up_at' => $validated['next_follow_up_at'],
            'last_contacted_at' => now(),
        ]);

        return redirect()->route('leads.show', $lead)
            ->with('success', 'Lead updated successfully.');
    }

    /**
     * Remove the specified lead
     */
    public function destroy(Lead $lead)
    {
        $this->authorize('leads.delete');

        $lead->delete();

        return redirect()->route('leads.index')
            ->with('success', 'Lead deleted successfully.');
    }

    /**
     * Convert lead to student
     */
    public function convertToStudent(Request $request, Lead $lead)
    {
        $this->authorize('leads.edit');

        if ($lead->isConverted()) {
            return back()->with('error', 'Lead is already converted to a student.');
        }

        $validated = $request->validate([
            'student_name' => 'required|string|max:255',
            'student_email' => 'required|email|max:255',
            'student_phone' => 'required|string|max:20',
        ]);

        $student = $lead->convertToStudent([
            'name' => $validated['student_name'],
            'email' => $validated['student_email'],
            'phone' => $validated['student_phone'],
        ]);

        return redirect()->route('students.show', $student)
            ->with('success', 'Lead converted to student successfully.');
    }

    /**
     * Mark lead as lost
     */
    public function markAsLost(Request $request, Lead $lead)
    {
        $this->authorize('leads.edit');

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $lead->update([
            'status' => 'lost',
            'follow_up_notes' => ($lead->follow_up_notes ? $lead->follow_up_notes . "\n" : "") . 
                                "Lost: " . ($validated['reason'] ?? 'No reason provided'),
        ]);

        return back()->with('success', 'Lead marked as lost.');
    }

    /**
     * Get leads pending follow-up
     */
    public function pendingFollowUp()
    {
        $this->authorize('leads.view');

        $leads = Lead::where('branch_id', auth()->user()->branch_id)
            ->pendingFollowUp()
            ->with(['branch', 'assignedTo'])
            ->orderBy('next_follow_up_at')
            ->paginate(20);

        return view('leads.pending-followup', compact('leads'));
    }
}
