<?php

namespace App\Services;

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use App\Models\Payment;
use App\Models\Fee;
use App\Models\Student;
use App\Events\PaymentCompleted;
use Illuminate\Support\Facades\Log;

class RazorpayService
{
    protected $api;
    protected $keyId;
    protected $keySecret;

    public function __construct()
    {
        $this->keyId = config('services.razorpay.key');
        $this->keySecret = config('services.razorpay.secret');
        $this->api = new Api($this->keyId, $this->keySecret);
    }

    /**
     * Create Razorpay order
     */
    public function createOrder($amount, $currency = 'INR', $receipt = null, $notes = [])
    {
        try {
            $orderData = [
                'amount' => $amount * 100, // Amount in paise
                'currency' => $currency,
                'receipt' => $receipt,
                'notes' => $notes
            ];

            $order = $this->api->order->create($orderData);
            
            Log::info('Razorpay order created', [
                'order_id' => $order['id'],
                'amount' => $amount,
                'receipt' => $receipt
            ]);

            return $order;
        } catch (\Exception $e) {
            Log::error('Razorpay order creation failed', [
                'error' => $e->getMessage(),
                'amount' => $amount,
                'receipt' => $receipt
            ]);
            
            throw new \Exception('Failed to create payment order: ' . $e->getMessage());
        }
    }

    /**
     * Create payment record and Razorpay order
     */
    public function createPayment(Fee $fee, Student $student, $amount = null)
    {
        try {
            $paymentAmount = $amount ?? $fee->amount;
            
            // Create payment record
            $payment = Payment::create([
                'fee_id' => $fee->id,
                'student_id' => $student->id,
                'amount' => $paymentAmount,
                'currency' => 'INR',
                'status' => 'pending',
                'payment_method' => 'razorpay',
            ]);

            // Create Razorpay order
            $receipt = 'fee_' . $fee->id . '_student_' . $student->id . '_' . time();
            $notes = [
                'fee_id' => $fee->id,
                'student_id' => $student->id,
                'student_name' => $student->name,
                'fee_type' => $fee->type,
            ];

            $order = $this->createOrder($paymentAmount, 'INR', $receipt, $notes);

            // Update payment with order ID
            $payment->update([
                'razorpay_order_id' => $order['id'],
                'payment_details' => [
                    'order_data' => $order->toArray(),
                    'created_at' => now()->toISOString(),
                ]
            ]);

            return [
                'payment' => $payment,
                'order' => $order,
                'key_id' => $this->keyId
            ];

        } catch (\Exception $e) {
            Log::error('Payment creation failed', [
                'error' => $e->getMessage(),
                'fee_id' => $fee->id,
                'student_id' => $student->id
            ]);
            
            throw new \Exception('Failed to create payment: ' . $e->getMessage());
        }
    }

    /**
     * Verify payment signature
     */
    public function verifyPayment($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)
    {
        try {
            $attributes = [
                'razorpay_order_id' => $razorpayOrderId,
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_signature' => $razorpaySignature
            ];

            $this->api->utility->verifyPaymentSignature($attributes);
            
            Log::info('Payment signature verified', [
                'order_id' => $razorpayOrderId,
                'payment_id' => $razorpayPaymentId
            ]);

            return true;
        } catch (SignatureVerificationError $e) {
            Log::error('Payment signature verification failed', [
                'error' => $e->getMessage(),
                'order_id' => $razorpayOrderId,
                'payment_id' => $razorpayPaymentId
            ]);
            
            return false;
        }
    }

    /**
     * Process successful payment
     */
    public function processSuccessfulPayment($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)
    {
        try {
            // Verify signature
            if (!$this->verifyPayment($razorpayOrderId, $razorpayPaymentId, $razorpaySignature)) {
                throw new \Exception('Payment signature verification failed');
            }

            // Find payment record
            $payment = Payment::where('razorpay_order_id', $razorpayOrderId)->first();
            
            if (!$payment) {
                throw new \Exception('Payment record not found');
            }

            // Fetch payment details from Razorpay
            $razorpayPayment = $this->api->payment->fetch($razorpayPaymentId);

            // Update payment record
            $payment->update([
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_signature' => $razorpaySignature,
                'paid_amount' => $razorpayPayment['amount'] / 100, // Convert from paise
                'status' => 'completed',
                'paid_at' => now(),
                'payment_details' => array_merge($payment->payment_details ?? [], [
                    'razorpay_payment' => $razorpayPayment->toArray(),
                    'completed_at' => now()->toISOString(),
                ])
            ]);

            // Update fee status if fully paid
            $this->updateFeeStatus($payment->fee, $payment->student);

            // Fire payment completed event
            event(new PaymentCompleted($payment));

            Log::info('Payment processed successfully', [
                'payment_id' => $payment->id,
                'razorpay_payment_id' => $razorpayPaymentId,
                'amount' => $payment->paid_amount
            ]);

            return $payment;

        } catch (\Exception $e) {
            Log::error('Payment processing failed', [
                'error' => $e->getMessage(),
                'order_id' => $razorpayOrderId,
                'payment_id' => $razorpayPaymentId
            ]);
            
            throw new \Exception('Failed to process payment: ' . $e->getMessage());
        }
    }

    /**
     * Process failed payment
     */
    public function processFailedPayment($razorpayOrderId, $errorCode = null, $errorDescription = null)
    {
        try {
            $payment = Payment::where('razorpay_order_id', $razorpayOrderId)->first();
            
            if ($payment) {
                $payment->update([
                    'status' => 'failed',
                    'payment_details' => array_merge($payment->payment_details ?? [], [
                        'error_code' => $errorCode,
                        'error_description' => $errorDescription,
                        'failed_at' => now()->toISOString(),
                    ])
                ]);

                Log::info('Payment marked as failed', [
                    'payment_id' => $payment->id,
                    'order_id' => $razorpayOrderId,
                    'error_code' => $errorCode
                ]);
            }

            return $payment;

        } catch (\Exception $e) {
            Log::error('Failed payment processing error', [
                'error' => $e->getMessage(),
                'order_id' => $razorpayOrderId
            ]);
            
            throw new \Exception('Failed to process failed payment: ' . $e->getMessage());
        }
    }

    /**
     * Update fee status based on payments
     */
    protected function updateFeeStatus(Fee $fee, Student $student)
    {
        $totalPaid = Payment::where('fee_id', $fee->id)
            ->where('student_id', $student->id)
            ->where('status', 'completed')
            ->sum('paid_amount');

        // Update fee record or create fee payment record
        // This depends on your fee structure - you might need to adjust this
        Log::info('Fee payment status updated', [
            'fee_id' => $fee->id,
            'student_id' => $student->id,
            'total_paid' => $totalPaid,
            'fee_amount' => $fee->amount
        ]);
    }

    /**
     * Refund payment
     */
    public function refundPayment($paymentId, $amount = null, $notes = [])
    {
        try {
            $payment = Payment::findOrFail($paymentId);
            
            if (!$payment->razorpay_payment_id) {
                throw new \Exception('Razorpay payment ID not found');
            }

            $refundAmount = $amount ? ($amount * 100) : null; // Convert to paise if specified
            
            $refund = $this->api->payment->fetch($payment->razorpay_payment_id)->refund([
                'amount' => $refundAmount,
                'notes' => $notes
            ]);

            // Update payment status
            $payment->update([
                'status' => 'refunded',
                'payment_details' => array_merge($payment->payment_details ?? [], [
                    'refund_data' => $refund->toArray(),
                    'refunded_at' => now()->toISOString(),
                ])
            ]);

            Log::info('Payment refunded successfully', [
                'payment_id' => $payment->id,
                'refund_id' => $refund['id'],
                'amount' => $refund['amount'] / 100
            ]);

            return $refund;

        } catch (\Exception $e) {
            Log::error('Payment refund failed', [
                'error' => $e->getMessage(),
                'payment_id' => $paymentId
            ]);
            
            throw new \Exception('Failed to refund payment: ' . $e->getMessage());
        }
    }

    /**
     * Get payment details from Razorpay
     */
    public function getPaymentDetails($razorpayPaymentId)
    {
        try {
            return $this->api->payment->fetch($razorpayPaymentId);
        } catch (\Exception $e) {
            Log::error('Failed to fetch payment details', [
                'error' => $e->getMessage(),
                'payment_id' => $razorpayPaymentId
            ]);
            
            throw new \Exception('Failed to fetch payment details: ' . $e->getMessage());
        }
    }
}