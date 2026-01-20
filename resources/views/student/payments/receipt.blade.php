<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - {{ $payment->receipt_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
            line-height: 1.6;
        }
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            overflow: hidden;
        }
        .receipt-header {
            background: #3B82F6;
            color: white;
            padding: 30px;
            text-align: center;
        }
        .receipt-header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: bold;
        }
        .receipt-header p {
            margin: 5px 0 0 0;
            font-size: 16px;
            opacity: 0.9;
        }
        .receipt-body {
            padding: 30px;
        }
        .receipt-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        .receipt-info div {
            flex: 1;
            min-width: 250px;
            margin-bottom: 20px;
        }
        .receipt-info h3 {
            margin: 0 0 10px 0;
            color: #374151;
            font-size: 16px;
            border-bottom: 2px solid #E5E7EB;
            padding-bottom: 5px;
        }
        .receipt-info p {
            margin: 5px 0;
            font-size: 14px;
        }
        .receipt-info strong {
            color: #111827;
        }
        .payment-details {
            background: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .payment-details h3 {
            margin: 0 0 15px 0;
            color: #374151;
            font-size: 18px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #E5E7EB;
        }
        .detail-row:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 16px;
            color: #059669;
        }
        .detail-row span:first-child {
            color: #6B7280;
        }
        .detail-row span:last-child {
            color: #111827;
            font-weight: 500;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-completed {
            background: #D1FAE5;
            color: #065F46;
        }
        .status-pending {
            background: #FEF3C7;
            color: #92400E;
        }
        .status-failed {
            background: #FEE2E2;
            color: #991B1B;
        }
        .receipt-footer {
            background: #F9FAFB;
            padding: 20px 30px;
            border-top: 1px solid #E5E7EB;
            text-align: center;
            font-size: 12px;
            color: #6B7280;
        }
        .receipt-footer p {
            margin: 5px 0;
        }
        .watermark {
            position: relative;
            overflow: hidden;
        }
        .watermark::before {
            content: "PAID";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 120px;
            font-weight: bold;
            color: rgba(34, 197, 94, 0.1);
            z-index: 0;
            pointer-events: none;
        }
        .content {
            position: relative;
            z-index: 1;
        }
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            .receipt-container {
                border: none;
                border-radius: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">
            <h1>Payment Receipt</h1>
            <p>{{ config('app.name') }} - Education Management System</p>
        </div>

        <div class="receipt-body {{ $payment->isCompleted() ? 'watermark' : '' }}">
            <div class="content">
                <!-- Receipt Information -->
                <div class="receipt-info">
                    <div>
                        <h3>Receipt Details</h3>
                        <p><strong>Receipt Number:</strong> {{ $payment->receipt_number ?? 'N/A' }}</p>
                        <p><strong>Payment ID:</strong> {{ $payment->id }}</p>
                        <p><strong>Date Issued:</strong> {{ now()->format('M d, Y H:i A') }}</p>
                        <p><strong>Status:</strong> 
                            <span class="status-badge status-{{ $payment->status }}">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </p>
                    </div>

                    <div>
                        <h3>Student Information</h3>
                        <p><strong>Name:</strong> {{ $payment->student->name }}</p>
                        <p><strong>Student ID:</strong> {{ $payment->student->id }}</p>
                        <p><strong>Email:</strong> {{ $payment->student->email }}</p>
                        @if($payment->student->phone)
                            <p><strong>Phone:</strong> {{ $payment->student->phone }}</p>
                        @endif
                    </div>
                </div>

                <!-- Fee Information -->
                <div class="payment-details">
                    <h3>Fee Information</h3>
                    <div class="detail-row">
                        <span>Fee Name:</span>
                        <span>{{ $payment->fee->name }}</span>
                    </div>
                    <div class="detail-row">
                        <span>Fee Type:</span>
                        <span>{{ ucfirst($payment->fee->type) }}</span>
                    </div>
                    <div class="detail-row">
                        <span>Description:</span>
                        <span>{{ $payment->fee->description }}</span>
                    </div>
                    @if($payment->fee->batch)
                        <div class="detail-row">
                            <span>Batch:</span>
                            <span>{{ $payment->fee->batch->name }}</span>
                        </div>
                    @endif
                    <div class="detail-row">
                        <span>Due Date:</span>
                        <span>{{ $payment->fee->due_date->format('M d, Y') }}</span>
                    </div>
                    <div class="detail-row">
                        <span>Total Fee Amount:</span>
                        <span>₹{{ number_format($payment->fee->amount, 2) }}</span>
                    </div>
                </div>

                <!-- Payment Information -->
                <div class="payment-details">
                    <h3>Payment Information</h3>
                    <div class="detail-row">
                        <span>Payment Method:</span>
                        <span>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</span>
                    </div>
                    <div class="detail-row">
                        <span>Payment Date:</span>
                        <span>{{ $payment->created_at->format('M d, Y H:i A') }}</span>
                    </div>
                    @if($payment->paid_at)
                        <div class="detail-row">
                            <span>Completion Date:</span>
                            <span>{{ $payment->paid_at->format('M d, Y H:i A') }}</span>
                        </div>
                    @endif
                    <div class="detail-row">
                        <span>Currency:</span>
                        <span>{{ $payment->currency }}</span>
                    </div>
                    <div class="detail-row">
                        <span>Amount Paid:</span>
                        <span>₹{{ number_format($payment->paid_amount ?? $payment->amount, 2) }}</span>
                    </div>
                </div>

                <!-- Transaction Details (if Razorpay) -->
                @if($payment->payment_method === 'razorpay' && ($payment->razorpay_order_id || $payment->razorpay_payment_id))
                    <div class="payment-details">
                        <h3>Transaction Details</h3>
                        @if($payment->razorpay_order_id)
                            <div class="detail-row">
                                <span>Razorpay Order ID:</span>
                                <span style="font-family: monospace; font-size: 12px;">{{ $payment->razorpay_order_id }}</span>
                            </div>
                        @endif
                        @if($payment->razorpay_payment_id)
                            <div class="detail-row">
                                <span>Razorpay Payment ID:</span>
                                <span style="font-family: monospace; font-size: 12px;">{{ $payment->razorpay_payment_id }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Payment Summary -->
                <div class="payment-details" style="background: #EFF6FF; border-color: #DBEAFE;">
                    <h3 style="color: #1E40AF;">Payment Summary</h3>
                    <div class="detail-row">
                        <span>Total Amount:</span>
                        <span style="color: #1E40AF; font-size: 18px;">₹{{ number_format($payment->paid_amount ?? $payment->amount, 2) }}</span>
                    </div>
                </div>

                @if($payment->notes)
                    <div class="payment-details">
                        <h3>Notes</h3>
                        <p style="margin: 0; color: #6B7280;">{{ $payment->notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="receipt-footer">
            <p><strong>{{ config('app.name') }}</strong></p>
            <p>This is a computer-generated receipt and does not require a signature.</p>
            <p>For any queries, please contact the institute administration.</p>
            <p>Generated on: {{ now()->format('M d, Y H:i A') }}</p>
        </div>
    </div>
</body>
</html>