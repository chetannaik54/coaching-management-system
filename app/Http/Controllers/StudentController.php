<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Branch;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class StudentController extends Controller
{
    use AuthorizesRequests;
    public function __construct()
    {
        // Middleware is now applied in routes or using attributes
        // No need for constructor middleware in Laravel 11
    }

    /**
     * Display a listing of students
     */
    public function index(Request $request)
    {
        $query = Student::with('branch');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        // Branch filter (for owners)
        if ($request->filled('branch_id') && Auth::user()->hasRole('owner')) {
            $query->where('branch_id', $request->get('branch_id'));
        }

        $students = $query->latest()->paginate(15);

        // Get branches for filter (owners only)
        $branches = Auth::user()->hasRole('owner') ? Branch::all() : collect();

        return view('students.index', compact('students', 'branches'));
    }

    /**
     * Show the form for creating a new student
     */
    public function create()
    {
        $branches = Auth::user()->getAccessibleBranches();
        return view('students.create', compact('branches'));
    }

    /**
     * Store a newly created student
     */
    public function store(StoreStudentRequest $request)
    {
        $validated = $request->validated();

        // Set branch_id if not owner
        if (!Auth::user()->hasRole('owner')) {
            $validated['branch_id'] = Auth::user()->branch_id;
        }

        $student = Student::create($validated);

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student created successfully.');
    }

    /**
     * Display the specified student
     */
    public function show(Student $student)
    {
        $student->load(['branch', 'batches', 'attendances', 'feeRecords']);
        
        return view('students.show', compact('student'));
    }

    /**
     * Show the form for editing the specified student
     */
    public function edit(Student $student)
    {
        $branches = Auth::user()->getAccessibleBranches();
        return view('students.edit', compact('student', 'branches'));
    }

    /**
     * Update the specified student
     */
    public function update(UpdateStudentRequest $request, Student $student)
    {
        $validated = $request->validated();

        // Prevent branch change if not owner
        if (!Auth::user()->hasRole('owner')) {
            unset($validated['branch_id']);
        }

        $student->update($validated);

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully.');
    }

    /**
     * Remove the specified student (soft delete)
     */
    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully.');
    }

    /**
     * Toggle student status (active/inactive)
     */
    public function toggleStatus(Student $student)
    {
        // Check if user has permission to edit students
        if (!Auth::user()->can('students.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $newStatus = $student->status === 'active' ? 'inactive' : 'active';
        $student->update(['status' => $newStatus]);

        return redirect()
            ->back()
            ->with('success', "Student status changed to {$newStatus}.");
    }
}