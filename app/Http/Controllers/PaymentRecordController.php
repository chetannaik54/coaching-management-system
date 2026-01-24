<?php

namespace App\Http\Controllers;

use App\Models\FeeRecord;
use App\Models\Student;
use App\Models\Fee;
use App\Services\FeeService;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentRecordController extends Controller
{
    protected $feeService;
    protected $fileUploadService;

    public function __construct(FeeService $feeService, FileUploadService $fileUploadService)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->feeService = $feeService;
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Show payment recording interface
     */
    public function index()
    {
        $this->authorize('payments.record');

        // Get pending and partial fee records
        $feeRecords = FeeRecord::with(['student', 'fee'])
            ->whereIn('status', ['pending', 'partial', 'overdue'])
            ->orderBy('due_date', 'asc')
            ->paginate(20);

        return view('payments.record.index', compact('feeRecords'));
    }

    /**
     * Show payment recording form for specific fee record
     */
    public function create(FeeRecord $feeRecord)
    {
        $this->authorize('payments.record');

        $feeRecord->load(['student', 'fee']);

        $remainingAmount = $feeRecord->getRemainingAmount();
        $paymentHistory = $this->getPaymentHistory($feeRecord);

        return view('payments.record.create', compact('feeRecord', 'remainingAmount', 'paymentHistory'));
    }

    /**
     * Record a payment
     */
    public function store(Request $request, FeeRecord $feeRecord)
    {
        $this->authorize('payments.record');

        $remainingAmount = $feeRecord->getRemainingAmount();

        $validated = $request->validate([
            'amount' => "required|numeric|min:0.01|max:{$remainingAmount}",
            'payment_method' => 'required|in:cash,bank_transfer,cheque,card,upi,online',
            'transaction_id' => 'nullable|string|max:255',
            'payment_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:500',
            'receipt_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB max
        ]);

        try {
            $receiptPath = null;
            
            // Handle receipt file upload with validation
            if ($request->hasFile('receipt_file')) {
                $file = $request->file('receipt_file');
                
                // Validate the file
                $validation = $this->fileUploadService->validateReceiptFile($file);
                if (!$validation['valid']) {
                    return back()
                        ->withInput()
                        ->withErrors(['receipt_file' => implode(', ', $validation['errors'])]);
                }
                
                // Upload the file
                $receiptPath = $this->fileUploadService->uploadPaymentReceipt($file, $feeRecord->id);
            }

            $paymentData = [
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'transaction_id' => $validated['transaction_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'receipt_path' => $receiptPath,
            ];

            $updatedFeeRecord = $this->feeService->recordPayment($feeRecord, $paymentData);

            return redirect()->route('payments.record.show', $updatedFeeRecord)
                ->with('success', 'Payment recorded successfully!');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to record payment: ' . $e->getMessage());
        }
    }

    /**
     * Show payment details
     */
    public function show(FeeRecord $feeRecord)
    {
        $this->authorize('payments.view');

        $feeRecord->load(['student', 'fee', 'recordedBy']);
        $paymentHistory = $this->getPaymentHistory($feeRecord);

        return view('payments.record.show', compact('feeRecord', 'paymentHistory'));
    }

    /**
     * Show bulk payment recording interface
     */
    public function bulkCreate()
    {
        $this->authorize('payments.record');

        $students = Student::where('status', 'active')
            ->with(['feeRecords' => function ($query) {
                $query->whereIn('status', ['pending', 'partial', 'overdue'])
                      ->with('fee');
            }])
            ->get()
            ->filter(function ($student) {
                return $student->feeRecords->count() > 0;
            });

        return view('payments.record.bulk-create', compact('students'));
    }

    /**
     * Process bulk payment recording
     */
    public function bulkStore(Request $request)
    {
        $this->authorize('payments.record');

        $validated = $request->validate([
            'payments' => 'required|array',
            'payments.*.fee_record_id' => 'required|exists:fee_records,id',
            'payments.*.amount' => 'required|numeric|min:0.01',
            'payments.*.payment_method' => 'required|in:cash,bank_transfer,cheque,card,upi,online',
            'payments.*.transaction_id' => 'nullable|string|max:255',
            'payments.*.notes' => 'nullable|string|max:500',
        ]);

        $successful = [];
        $errors = [];

        foreach ($validated['payments'] as $paymentData) {
            try {
                $feeRecord = FeeRecord::findOrFail($paymentData['fee_record_id']);
                $remainingAmount = $feeRecord->getRemainingAmount();

                if ($paymentData['amount'] > $remainingAmount) {
                    $errors[] = [
                        'fee_record_id' => $paymentData['fee_record_id'],
                        'student_name' => $feeRecord->student->name,
                        'fee_name' => $feeRecord->fee->name,
                        'error' => 'Payment amount exceeds remaining amount'
                    ];
                    continue;
                }

                $this->feeService->recordPayment($feeRecord, $paymentData);
                $successful[] = [
                    'fee_record_id' => $paymentData['fee_record_id'],
                    'student_name' => $feeRecord->student->name,
                    'fee_name' => $feeRecord->fee->name,
                    'amount' => $paymentData['amount']
                ];

            } catch (\Exception $e) {
                $errors[] = [
                    'fee_record_id' => $paymentData['fee_record_id'],
                    'error' => $e->getMessage()
                ];
            }
        }

        $message = "Bulk payment processing completed! ";
        $message .= "Successful: " . count($successful) . ", ";
        $message .= "Errors: " . count($errors);

        if (count($errors) > 0) {
            session()->flash('bulk_payment_errors', $errors);
        }

        return back()->with('success', $message);
    }

    /**
     * Download receipt file
     */
    public function downloadReceipt(FeeRecord $feeRecord)
    {
        $this->authorize('payments.view');

        if (!$feeRecord->receipt_path || !Storage::disk('public')->exists($feeRecord->receipt_path)) {
            return back()->with('error', 'Receipt file not found');
        }

        return Storage::disk('public')->download($feeRecord->receipt_path);
    }

    /**
     * Update receipt file for existing payment
     */
    public function updateReceipt(Request $request, FeeRecord $feeRecord)
    {
        $this->authorize('payments.record');

        $validated = $request->validate([
            'receipt_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB max
        ]);

        try {
            $file = $request->file('receipt_file');
            
            // Validate the file
            $validation = $this->fileUploadService->validateReceiptFile($file);
            if (!$validation['valid']) {
                return back()->withErrors(['receipt_file' => implode(', ', $validation['errors'])]);
            }
            
            // Delete old receipt if exists
            if ($feeRecord->receipt_path) {
                $this->fileUploadService->deleteFile($feeRecord->receipt_path);
            }
            
            // Upload new receipt
            $receiptPath = $this->fileUploadService->uploadPaymentReceipt($file, $feeRecord->id);
            
            // Update fee record
            $feeRecord->update(['receipt_path' => $receiptPath]);

            return back()->with('success', 'Receipt updated successfully!');

        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update receipt: ' . $e->getMessage());
        }
    }

    /**
     * Delete receipt file
     */
    public function deleteReceipt(FeeRecord $feeRecord)
    {
        $this->authorize('payments.record');

        try {
            if ($feeRecord->receipt_path) {
                $this->fileUploadService->deleteFile($feeRecord->receipt_path);
                $feeRecord->update(['receipt_path' => null]);
                
                return back()->with('success', 'Receipt deleted successfully!');
            }
            
            return back()->with('error', 'No receipt found to delete');

        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete receipt: ' . $e->getMessage());
        }
    }

    /**
     * Search fee records for payment
     */
    public function search(Request $request)
    {
        $this->authorize('payments.record');

        $validated = $request->validate([
            'search' => 'required|string|min:2',
            'status' => 'nullable|in:pending,partial,overdue,paid',
        ]);

        $query = FeeRecord::with(['student', 'fee'])
            ->whereHas('student', function ($q) use ($validated) {
                $q->where('name', 'like', '%' . $validated['search'] . '%')
                  ->orWhere('email', 'like', '%' . $validated['search'] . '%')
                  ->orWhere('phone', 'like', '%' . $validated['search'] . '%');
            })
            ->orWhereHas('fee', function ($q) use ($validated) {
                $q->where('name', 'like', '%' . $validated['search'] . '%');
            });

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        } else {
            $query->whereIn('status', ['pending', 'partial', 'overdue']);
        }

        $feeRecords = $query->orderBy('due_date', 'asc')->paginate(20);

        return view('payments.record.index', compact('feeRecords'))
            ->with('search', $validated['search']);
    }

    /**
     * Get payment history for a fee record
     */
    protected function getPaymentHistory(FeeRecord $feeRecord): array
    {
        // This is a simplified version - in a real system you might want to track individual payment transactions
        $history = [];

        if ($feeRecord->paid_amount > 0) {
            $history[] = [
                'date' => $feeRecord->paid_date,
                'amount' => $feeRecord->paid_amount,
                'method' => $feeRecord->payment_method,
                'transaction_id' => $feeRecord->transaction_id,
                'recorded_by' => $feeRecord->recordedBy->name ?? 'System',
                'notes' => $feeRecord->notes,
            ];
        }

        return $history;
    }
}