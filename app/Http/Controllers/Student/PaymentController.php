<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Fee;
use App\Models\Payment;
use App\Models\Student;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Events\PaymentCompleted;

class PaymentController extends Controller
{
    protected $razorpayService;

    public function __construct(RazorpayService $razorpayService)
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->middleware('role:student');
        $this->razorpayService = $razorpayService;
    }

    private function getStudent()
    {
        return Student::where('email', Auth::user()->email)->first();
    }

    /**
     * Display payment history
     */
    public function index()
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        $payments = Payment::where('student_id', $student->id)
            ->with(['fee'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $stats = [
            'total_paid' => Payment::byStudent($student->id)->completed()->sum('paid_amount'),
            'pending_payments' => Payment::byStudent($student->id)->pending()->count(),
            'total_transactions' => Payment::byStudent($student->id)->count(),
            'last_payment' => Payment::byStudent($student->id)->completed()->latest()->first(),
        ];

        return view('student.payments.index', compact('payments', 'stats'));
    }

    /**
     * Show payment form for a fee
     */
    public function create(Fee $fee)
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        // Check if student is enrolled in this fee's batch
        if (!$student->batches()->where('batch_id', $fee->batch_id)->exists()) {
            abort(403, 'You are not enrolled in this batch.');
        }

        // Check for existing payments
        $existingPayments = Payment::where('fee_id', $fee->id)
            ->where('student_id', $student->id)
            ->get();

        $totalPaid = $existingPayments->where('status', 'completed')->sum('paid_amount');
        $pendingPayment = $existingPayments->where('status', 'pending')->first();
        $remainingAmount = max(0, $fee->amount - $totalPaid);

        return view('student.payments.create', compact(
            'fee', 
            'student', 
            'existingPayments', 
            'totalPaid', 
            'pendingPayment', 
            'remainingAmount'
        ));
    }

    /**
     * Initiate payment process
     */
    public function store(Request $request, Fee $fee)
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        // Check if student is enrolled in this fee's batch
        if (!$student->batches()->where('batch_id', $fee->batch_id)->exists()) {
            abort(403, 'You are not enrolled in this batch.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1|max:' . $fee->amount,
            'payment_method' => 'required|in:razorpay,cash,bank_transfer',
        ]);

        try {
            DB::beginTransaction();

            // Check for existing pending payment
            $existingPending = Payment::where('fee_id', $fee->id)
                ->where('student_id', $student->id)
                ->where('status', 'pending')
                ->first();

            if ($existingPending) {
                return back()->with('error', 'You already have a pending payment for this fee.');
            }

            // Calculate remaining amount
            $totalPaid = Payment::where('fee_id', $fee->id)
                ->where('student_id', $student->id)
                ->where('status', 'completed')
                ->sum('paid_amount');

            $remainingAmount = $fee->amount - $totalPaid;

            if ($validated['amount'] > $remainingAmount) {
                return back()->with('error', 'Payment amount exceeds remaining fee amount.');
            }

            if ($validated['payment_method'] === 'razorpay') {
                // Create Razorpay payment
                $paymentData = $this->razorpayService->createPayment($fee, $student, $validated['amount']);
                
                DB::commit();

                return view('student.payments.razorpay', [
                    'payment' => $paymentData['payment'],
                    'order' => $paymentData['order'],
                    'key_id' => $paymentData['key_id'],
                    'fee' => $fee,
                    'student' => $student,
                ]);
            } else {
                // Handle offline payment methods
                $payment = Payment::create([
                    'fee_id' => $fee->id,
                    'student_id' => $student->id,
                    'amount' => $validated['amount'],
                    'currency' => 'INR',
                    'status' => 'pending',
                    'payment_method' => $validated['payment_method'],
                    'notes' => 'Offline payment - awaiting verification',
                ]);

                DB::commit();

                return redirect()->route('student.payments.show', $payment)
                    ->with('success', 'Payment request submitted. Please complete the payment using the selected method.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment initiation failed', [
                'error' => $e->getMessage(),
                'fee_id' => $fee->id,
                'student_id' => $student->id
            ]);

            return back()->with('error', 'Failed to initiate payment. Please try again.');
        }
    }

    /**
     * Handle Razorpay payment success
     */
    public function success(Request $request)
    {
        $validated = $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        try {
            $payment = $this->razorpayService->processSuccessfulPayment(
                $validated['razorpay_order_id'],
                $validated['razorpay_payment_id'],
                $validated['razorpay_signature']
            );

            return redirect()->route('student.payments.show', $payment)
                ->with('success', 'Payment completed successfully!');

        } catch (\Exception $e) {
            Log::error('Payment success handling failed', [
                'error' => $e->getMessage(),
                'order_id' => $validated['razorpay_order_id']
            ]);

            return redirect()->route('student.payments.index')
                ->with('error', 'Payment verification failed. Please contact support if amount was deducted.');
        }
    }

    /**
     * Handle Razorpay payment failure
     */
    public function failure(Request $request)
    {
        $orderId = $request->input('razorpay_order_id');
        $errorCode = $request->input('error_code');
        $errorDescription = $request->input('error_description');

        try {
            if ($orderId) {
                $this->razorpayService->processFailedPayment($orderId, $errorCode, $errorDescription);
            }

            return redirect()->route('student.payments.index')
                ->with('error', 'Payment failed. You can try again or contact support for assistance.');

        } catch (\Exception $e) {
            Log::error('Payment failure handling failed', [
                'error' => $e->getMessage(),
                'order_id' => $orderId
            ]);

            return redirect()->route('student.payments.index')
                ->with('error', 'Payment failed. Please contact support.');
        }
    }

    /**
     * Show payment details
     */
    public function show(Payment $payment)
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        if ($payment->student_id !== $student->id) {
            abort(403, 'Unauthorized access.');
        }

        $payment->load(['fee', 'student']);

        return view('student.payments.show', compact('payment'));
    }

    /**
     * Download payment receipt
     */
    public function downloadReceipt(Payment $payment)
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        if ($payment->student_id !== $student->id) {
            abort(403, 'Unauthorized access.');
        }

        if (!$payment->isCompleted()) {
            return back()->with('error', 'Receipt is only available for completed payments.');
        }

        // Generate PDF receipt
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('student.payments.receipt', compact('payment'));
        
        return $pdf->download('receipt-' . $payment->receipt_number . '.pdf');
    }

    /**
     * Retry failed payment
     */
    public function retry(Payment $payment)
    {
        $student = $this->getStudent();
        if (!$student) abort(404);

        if ($payment->student_id !== $student->id) {
            abort(403, 'Unauthorized access.');
        }

        if (!$payment->isFailed()) {
            return back()->with('error', 'Only failed payments can be retried.');
        }

        return redirect()->route('student.payments.create', $payment->fee);
    }
}