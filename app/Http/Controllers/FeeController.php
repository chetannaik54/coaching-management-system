<?php

namespace App\Http\Controllers;

use App\Models\Fee;
use App\Models\Batch;
use App\Models\Branch;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    /**
     * Display a listing of fees
     */
    public function index()
    {
        $this->authorize('fees.view');

        $fees = Fee::with(['branch', 'batch'])
            ->paginate(20);

        return view('fees.index', compact('fees'));
    }

    /**
     * Show the form for creating a new fee
     */
    public function create()
    {
        $this->authorize('fees.create');

        $branches = Branch::where('status', 'active')
            ->orderBy('name')
            ->get();

        $batches = Batch::where('status', 'active')
            ->orderBy('name')
            ->get();

        $feeTypes = ['tuition', 'registration', 'exam', 'material', 'activity', 'transport', 'other'];
        $applicableTo = ['student', 'batch'];

        return view('fees.create', compact('branches', 'batches', 'feeTypes', 'applicableTo'));
    }

    /**
     * Store a newly created fee
     */
    public function store(Request $request)
    {
        $this->authorize('fees.create');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'type' => 'required|in:tuition,registration,exam,material,activity,transport,other',
            'applicable_to' => 'required|in:student,batch',
            'batch_id' => 'nullable|exists:batches,id',
            'branch_id' => 'required|exists:branches,id',
            'is_mandatory' => 'boolean',
            'status' => 'required|in:active,inactive',
        ]);

        // If applicable_to is batch, batch_id is required
        if ($validated['applicable_to'] === 'batch' && !$validated['batch_id']) {
            return back()->withErrors(['batch_id' => 'Batch is required when applicable to batch']);
        }

        Fee::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'amount' => $validated['amount'],
            'type' => $validated['type'],
            'applicable_to' => $validated['applicable_to'],
            'batch_id' => $validated['batch_id'] ?? null,
            'branch_id' => $validated['branch_id'],
            'is_mandatory' => $validated['is_mandatory'] ?? false,
            'status' => $validated['status'],
        ]);

        return redirect()->route('fees.index')
            ->with('success', 'Fee created successfully');
    }

    /**
     * Display the specified fee
     */
    public function show(Fee $fee)
    {
        $this->authorize('fees.view');

        $fee->load(['branch', 'batch', 'feeRecords']);

        return view('fees.show', compact('fee'));
    }

    /**
     * Show the form for editing the fee
     */
    public function edit(Fee $fee)
    {
        $this->authorize('fees.edit');

        $branches = Branch::where('status', 'active')
            ->orderBy('name')
            ->get();

        $batches = Batch::where('status', 'active')
            ->orderBy('name')
            ->get();

        $feeTypes = ['tuition', 'registration', 'exam', 'material', 'activity', 'transport', 'other'];
        $applicableTo = ['student', 'batch'];

        return view('fees.edit', compact('fee', 'branches', 'batches', 'feeTypes', 'applicableTo'));
    }

    /**
     * Update the specified fee
     */
    public function update(Request $request, Fee $fee)
    {
        $this->authorize('fees.edit');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'type' => 'required|in:tuition,registration,exam,material,activity,transport,other',
            'applicable_to' => 'required|in:student,batch',
            'batch_id' => 'nullable|exists:batches,id',
            'branch_id' => 'required|exists:branches,id',
            'is_mandatory' => 'boolean',
            'status' => 'required|in:active,inactive',
        ]);

        // If applicable_to is batch, batch_id is required
        if ($validated['applicable_to'] === 'batch' && !$validated['batch_id']) {
            return back()->withErrors(['batch_id' => 'Batch is required when applicable to batch']);
        }

        $fee->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'amount' => $validated['amount'],
            'type' => $validated['type'],
            'applicable_to' => $validated['applicable_to'],
            'batch_id' => $validated['batch_id'] ?? null,
            'branch_id' => $validated['branch_id'],
            'is_mandatory' => $validated['is_mandatory'] ?? false,
            'status' => $validated['status'],
        ]);

        return redirect()->route('fees.show', $fee)
            ->with('success', 'Fee updated successfully');
    }

    /**
     * Remove the specified fee
     */
    public function destroy(Fee $fee)
    {
        $this->authorize('fees.delete');

        $fee->delete();

        return redirect()->route('fees.index')
            ->with('success', 'Fee deleted successfully');
    }
}
