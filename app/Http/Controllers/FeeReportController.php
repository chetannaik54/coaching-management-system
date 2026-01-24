<?php

namespace App\Http\Controllers;

use App\Models\Fee;
use App\Models\FeeRecord;
use App\Models\Student;
use App\Models\Batch;
use App\Models\Branch;
use App\Services\FeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Carbon\Carbon;

class FeeReportController extends Controller
{
    protected $feeService;

    public function __construct(FeeService $feeService)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->feeService = $feeService;
    }

    /**
     * Show fee reports dashboard
     */
    public function index()
    {
        $this->authorize('reports.view');

        $user = auth()->user();
        $branchId = $user->hasRole('owner') ? null : $user->branch_id;

        // Get dashboard summary
        $summary = $this->feeService->getOwnerDashboardFeeSummary($branchId);
        
        // Get recent collections (last 7 days)
        $recentCollections = FeeRecord::with(['student', 'fee'])
            ->where('paid_date', '>=', now()->subDays(7))
            ->when($branchId, function ($query) use ($branchId) {
                $query->whereHas('student', function ($q) use ($branchId) {
                    $q->where('branch_id', $branchId);
                });
            })
            ->orderBy('paid_date', 'desc')
            ->limit(10)
            ->get();

        // Get overdue records
        $overdueRecords = FeeRecord::with(['student', 'fee'])
            ->where('status', 'overdue')
            ->when($branchId, function ($query) use ($branchId) {
                $query->whereHas('student', function ($q) use ($branchId) {
                    $q->where('branch_id', $branchId);
                });
            })
            ->orderBy('due_date', 'asc')
            ->limit(10)
            ->get();

        return view('fees.reports.index', compact(
            'summary', 
            'recentCollections', 
            'overdueRecords'
        ));
    }

    /**
     * Show detailed fee collection report
     */
    public function collectionReport(Request $request)
    {
        $this->authorize('reports.view');

        $validated = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'branch_id' => 'nullable|exists:branches,id',
            'batch_id' => 'nullable|exists:batches,id',
            'status' => 'nullable|in:pending,paid,overdue,partial',
            'payment_date_from' => 'nullable|date',
            'payment_date_to' => 'nullable|date|after_or_equal:payment_date_from',
            'export' => 'nullable|in:excel,pdf',
        ]);

        $user = auth()->user();
        
        // Apply branch restriction for non-owners
        if (!$user->hasRole('owner') && isset($validated['branch_id'])) {
            if ($validated['branch_id'] != $user->branch_id) {
                abort(403, 'Unauthorized access to branch data');
            }
        }

        $filters = array_filter($validated, function ($value) {
            return $value !== null;
        });

        // Remove export from filters
        unset($filters['export']);

        $report = $this->feeService->getFeeCollectionReport($filters);

        // Handle export requests
        if ($request->has('export')) {
            return $this->exportReport($report, $validated['export'], $filters);
        }

        // Get filter options for the form
        $branches = $user->hasRole('owner') ? Branch::where('status', 'active')->get() : collect([$user->branch]);
        $batches = Batch::where('status', 'active')
            ->when(!$user->hasRole('owner'), function ($query) use ($user) {
                $query->where('branch_id', $user->branch_id);
            })
            ->get();

        return view('fees.reports.collection', compact(
            'report', 
            'filters', 
            'branches', 
            'batches'
        ));
    }

    /**
     * Show fee analytics dashboard
     */
    public function analytics()
    {
        $this->authorize('reports.view');

        $user = auth()->user();
        $branchId = $user->hasRole('owner') ? null : $user->branch_id;

        $analytics = $this->feeService->getFeeAnalytics($branchId);

        return view('fees.reports.analytics', compact('analytics'));
    }

    /**
     * Show outstanding dues report
     */
    public function outstandingDues(Request $request)
    {
        $this->authorize('reports.view');

        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'batch_id' => 'nullable|exists:batches,id',
            'overdue_only' => 'nullable|boolean',
            'amount_min' => 'nullable|numeric|min:0',
            'amount_max' => 'nullable|numeric|min:0',
        ]);

        $user = auth()->user();
        
        $query = FeeRecord::with(['student', 'fee'])
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->where(function ($q) {
                $q->whereRaw('amount > paid_amount');
            });

        // Apply branch restriction
        if (!$user->hasRole('owner')) {
            $query->whereHas('student', function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        } elseif (isset($validated['branch_id'])) {
            $query->whereHas('student', function ($q) use ($validated) {
                $q->where('branch_id', $validated['branch_id']);
            });
        }

        // Apply filters
        if (isset($validated['batch_id'])) {
            $query->whereHas('fee', function ($q) use ($validated) {
                $q->where('batch_id', $validated['batch_id']);
            });
        }

        if (isset($validated['overdue_only']) && $validated['overdue_only']) {
            $query->where('status', 'overdue');
        }

        if (isset($validated['amount_min'])) {
            $query->whereRaw('(amount - paid_amount) >= ?', [$validated['amount_min']]);
        }

        if (isset($validated['amount_max'])) {
            $query->whereRaw('(amount - paid_amount) <= ?', [$validated['amount_max']]);
        }

        $outstandingRecords = $query->orderBy('due_date', 'asc')->paginate(20);

        // Calculate summary
        $summary = [
            'total_records' => $outstandingRecords->total(),
            'total_outstanding' => $outstandingRecords->getCollection()->sum(function ($record) {
                return $record->getRemainingAmount();
            }),
            'overdue_count' => $outstandingRecords->getCollection()->where('status', 'overdue')->count(),
            'overdue_amount' => $outstandingRecords->getCollection()
                ->where('status', 'overdue')
                ->sum(function ($record) {
                    return $record->getRemainingAmount();
                }),
        ];

        // Get filter options
        $branches = $user->hasRole('owner') ? Branch::where('status', 'active')->get() : collect([$user->branch]);
        $batches = Batch::where('status', 'active')
            ->when(!$user->hasRole('owner'), function ($query) use ($user) {
                $query->where('branch_id', $user->branch_id);
            })
            ->get();

        return view('fees.reports.outstanding', compact(
            'outstandingRecords',
            'summary',
            'branches',
            'batches',
            'validated'
        ));
    }

    /**
     * Generate fee reminders
     */
    public function generateReminders(Request $request)
    {
        $this->authorize('fees.manage');

        $validated = $request->validate([
            'type' => 'required|in:due_soon,overdue,all',
            'days_ahead' => 'nullable|integer|min:1|max:30',
        ]);

        $options = [
            'type' => $validated['type'],
            'days_ahead' => $validated['days_ahead'] ?? 7,
        ];

        $reminderData = $this->feeService->generateFeeReminders($options);

        return view('fees.reports.reminders', compact('reminderData'));
    }

    /**
     * Export fee report
     */
    protected function exportReport($report, $format, $filters)
    {
        $filename = 'fee_collection_report_' . now()->format('Y_m_d_H_i_s');

        if ($format === 'excel') {
            return $this->exportToExcel($report, $filename, $filters);
        } elseif ($format === 'pdf') {
            return $this->exportToPdf($report, $filename, $filters);
        }

        return back()->with('error', 'Invalid export format');
    }

    /**
     * Export report to Excel
     */
    protected function exportToExcel($report, $filename, $filters)
    {
        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.xlsx"',
        ];

        $csvData = $this->generateCsvData($report);

        return Response::make($csvData, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.csv"',
        ]);
    }

    /**
     * Export report to PDF
     */
    protected function exportToPdf($report, $filename, $filters)
    {
        // This would require a PDF library like DomPDF or TCPDF
        // For now, return CSV as fallback
        return $this->exportToExcel($report, $filename, $filters);
    }

    /**
     * Generate CSV data from report
     */
    protected function generateCsvData($report)
    {
        $output = fopen('php://temp', 'r+');

        // Write headers
        fputcsv($output, [
            'Student Name',
            'Fee Name',
            'Amount',
            'Paid Amount',
            'Remaining Amount',
            'Due Date',
            'Paid Date',
            'Status',
            'Payment Method',
            'Transaction ID',
        ]);

        // Write data rows
        foreach ($report['records'] as $record) {
            fputcsv($output, [
                $record->student->name,
                $record->fee->name,
                $record->amount,
                $record->paid_amount,
                $record->getRemainingAmount(),
                $record->due_date ? $record->due_date->format('Y-m-d') : '',
                $record->paid_date ? $record->paid_date->format('Y-m-d') : '',
                ucfirst($record->status),
                $record->payment_method ?: '',
                $record->transaction_id ?: '',
            ]);
        }

        rewind($output);
        $csvData = stream_get_contents($output);
        fclose($output);

        return $csvData;
    }

    /**
     * Update fee statuses manually
     */
    public function updateStatuses()
    {
        $this->authorize('fees.manage');

        try {
            $results = $this->feeService->calculateAndUpdateAllFeeStatuses();

            $message = "Fee statuses updated successfully! ";
            $message .= "Processed: {$results['total_processed']}, ";
            $message .= "Updated to overdue: {$results['updated_to_overdue']}, ";
            $message .= "Updated to paid: {$results['updated_to_paid']}, ";
            $message .= "Updated to partial: {$results['updated_to_partial']}";

            if (count($results['errors']) > 0) {
                $message .= ", Errors: " . count($results['errors']);
                session()->flash('status_update_errors', $results['errors']);
            }

            return back()->with('success', $message);

        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update fee statuses: ' . $e->getMessage());
        }
    }
}