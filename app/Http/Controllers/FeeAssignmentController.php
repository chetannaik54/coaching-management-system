<?php

namespace App\Http\Controllers;

use App\Models\Fee;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Branch;
use App\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeeAssignmentController extends Controller
{
    protected $feeService;

    public function __construct(FeeService $feeService)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->feeService = $feeService;
    }

    /**
     * Show fee assignment interface
     */
    public function index()
    {
        $this->authorize('fees.assign');

        $fees = Fee::with(['branch', 'batch'])
            ->where('status', 'active')
            ->paginate(20);

        return view('fees.assignments.index', compact('fees'));
    }

    /**
     * Show form to assign fee to students
     */
    public function create(Fee $fee)
    {
        $this->authorize('fees.assign');

        $branches = Branch::where('status', 'active')->get();
        $batches = Batch::where('status', 'active')->get();

        // Get students who don't have this fee assigned yet
        $assignedStudentIds = $fee->feeRecords()->pluck('student_id');
        $availableStudents = Student::where('status', 'active')
            ->whereNotIn('id', $assignedStudentIds)
            ->with('batches')
            ->get();

        return view('fees.assignments.create', compact('fee', 'branches', 'batches', 'availableStudents'));
    }

    /**
     * Assign fee to selected students
     */
    public function store(Request $request, Fee $fee)
    {
        $this->authorize('fees.assign');

        $validated = $request->validate([
            'assignment_type' => 'required|in:students,batch,all_batch_students',
            'student_ids' => 'required_if:assignment_type,students|array',
            'student_ids.*' => 'exists:students,id',
            'batch_id' => 'required_if:assignment_type,batch,all_batch_students|exists:batches,id',
            'due_date' => 'nullable|date|after:today',
            'custom_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $options = [
                'due_date' => $validated['due_date'] ?? null,
                'amount' => $validated['custom_amount'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ];

            $result = null;

            switch ($validated['assignment_type']) {
                case 'students':
                    $result = $this->feeService->assignFeeToStudents($fee, $validated['student_ids'], $options);
                    break;

                case 'batch':
                case 'all_batch_students':
                    $batch = Batch::findOrFail($validated['batch_id']);
                    $result = $this->feeService->assignFeeToBatch($fee, $batch, $options);
                    break;
            }

            if ($result) {
                $message = "Fee assigned successfully! ";
                $message .= "Successful: {$result['successful_count']}, ";
                $message .= "Errors: {$result['error_count']}";

                if ($result['error_count'] > 0) {
                    session()->flash('assignment_errors', $result['errors']);
                }

                return redirect()->route('fees.assignments.show', $fee)
                    ->with('success', $message);
            }

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to assign fee: ' . $e->getMessage());
        }

        return back()->with('error', 'Invalid assignment type');
    }

    /**
     * Show fee assignment details
     */
    public function show(Fee $fee)
    {
        $this->authorize('fees.view');

        $fee->load(['feeRecords.student', 'feeRecords.recordedBy']);

        $summary = [
            'total_assigned' => $fee->feeRecords->count(),
            'total_amount' => $fee->feeRecords->sum('amount'),
            'total_collected' => $fee->feeRecords->sum('paid_amount'),
            'pending_count' => $fee->feeRecords->where('status', 'pending')->count(),
            'paid_count' => $fee->feeRecords->where('status', 'paid')->count(),
            'overdue_count' => $fee->feeRecords->where('status', 'overdue')->count(),
            'partial_count' => $fee->feeRecords->where('status', 'partial')->count(),
        ];

        $summary['collection_percentage'] = $summary['total_amount'] > 0 
            ? round(($summary['total_collected'] / $summary['total_amount']) * 100, 2)
            : 0;

        return view('fees.assignments.show', compact('fee', 'summary'));
    }

    /**
     * Remove fee assignment from student
     */
    public function destroy(Fee $fee, Student $student)
    {
        $this->authorize('fees.assign');

        $feeRecord = $fee->feeRecords()
            ->where('student_id', $student->id)
            ->first();

        if (!$feeRecord) {
            return back()->with('error', 'Fee assignment not found');
        }

        if ($feeRecord->paid_amount > 0) {
            return back()->with('error', 'Cannot remove fee assignment with payments');
        }

        $feeRecord->delete();

        return back()->with('success', 'Fee assignment removed successfully');
    }

    /**
     * Bulk assign fees to new enrollments
     */
    public function bulkAssignToNewEnrollments(Request $request)
    {
        $this->authorize('fees.assign');

        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'fee_ids' => 'required|array',
            'fee_ids.*' => 'exists:fees,id',
        ]);

        try {
            $batch = Batch::findOrFail($validated['batch_id']);
            $fees = Fee::whereIn('id', $validated['fee_ids'])->get();
            
            $results = [];
            $totalErrors = [];

            foreach ($fees as $fee) {
                $result = $this->feeService->assignFeeToBatch($fee, $batch);
                $results[] = [
                    'fee_name' => $fee->name,
                    'successful_count' => $result['successful_count'],
                    'error_count' => $result['error_count'],
                ];
                $totalErrors = array_merge($totalErrors, $result['errors']);
            }

            $totalSuccessful = collect($results)->sum('successful_count');
            $totalErrorCount = collect($results)->sum('error_count');

            $message = "Bulk assignment completed! ";
            $message .= "Total successful: {$totalSuccessful}, ";
            $message .= "Total errors: {$totalErrorCount}";

            if ($totalErrorCount > 0) {
                session()->flash('assignment_errors', $totalErrors);
            }

            return back()->with('success', $message);

        } catch (\Exception $e) {
            return back()->with('error', 'Bulk assignment failed: ' . $e->getMessage());
        }
    }

    /**
     * Auto-assign fees to student based on batch enrollment
     */
    public function autoAssign(Student $student)
    {
        $this->authorize('fees.assign');

        try {
            $result = $this->feeService->autoAssignFeesToStudent($student);

            $message = "Auto-assignment completed! ";
            $message .= "Successful: {$result['successful_count']}, ";
            $message .= "Errors: {$result['error_count']}";

            if ($result['error_count'] > 0) {
                session()->flash('assignment_errors', $result['errors']);
            }

            return back()->with('success', $message);

        } catch (\Exception $e) {
            return back()->with('error', 'Auto-assignment failed: ' . $e->getMessage());
        }
    }
}