@extends('emails.layout')

@section('content')
<h2>Payment Confirmation</h2>

<p>Dear {{ $student->name }},</p>

<p>Thank you for your payment! We have successfully received your payment and it has been processed. Below are the details of your transaction.</p>

<div class="success-box">
    <h3>✅ Payment Successful!</h3>
    <table class="details-table">
        <tr>
            <th>Receipt Number:</th>
            <td><strong>{{ $payment->receipt_number }}</strong></td>
        </tr>
        <tr>
            <th>Payment ID:</th>
            <td>{{ $payment->id }}</td>
        </tr>
        <tr>
            <th>Fee Type:</th>
            <td>{{ $fee->name }}</td>
        </tr>
        <tr>
            <th>Amount Paid:</th>
            <td><strong style="font-size: 18px; color: #059669;">₹{{ number_format($payment->paid_amount ?? $payment->amount, 2) }}</strong></td>
        </tr>
        <tr>
            <th>Payment Method:</th>
            <td>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
        </tr>
        <tr>
            <th>Payment Date:</th>
            <td>{{ $payment->paid_at->format('M d, Y H:i A') }}</td>
        </tr>
        <tr>
            <th>Status:</th>
            <td><strong style="color: #059669;">Completed</strong></td>
        </tr>
    </table>
</div>

@if($payment->payment_method === 'razorpay' && $payment->razorpay_payment_id)
<div class="info-box">
    <h3>Transaction Details:</h3>
    <table class="details-table">
        @if($payment->razorpay_order_id)
        <tr>
            <th>Order ID:</th>
            <td style="font-family: monospace; font-size: 12px;">{{ $payment->razorpay_order_id }}</td>
        </tr>
        @endif
        <tr>
            <th>Transaction ID:</th>
            <td style="font-family: monospace; font-size: 12px;">{{ $payment->razorpay_payment_id }}</td>
        </tr>
    </table>
</div>
@endif

<p>Your payment has been successfully processed and your account has been updated. You can download your official receipt using the button below:</p>

<a href="{{ $receiptUrl }}" class="button">Download Receipt</a>

<h3>What Happens Next?</h3>
<ul>
    <li>Your payment has been recorded in our system</li>
    <li>Your account balance has been updated</li>
    <li>You will continue to have access to all services</li>
    <li>A digital receipt is available for download</li>
</ul>

<div class="info-box">
    <h3>Important Information:</h3>
    <ul>
        <li><strong>Keep Your Receipt:</strong> Please save the receipt for your records</li>
        <li><strong>Payment Confirmation:</strong> This email serves as confirmation of payment</li>
        <li><strong>Account Updated:</strong> Your payment status has been updated in real-time</li>
        <li><strong>Support Available:</strong> Contact us if you have any questions</li>
    </ul>
</div>

@if($payment->payment_method === 'cash' || $payment->payment_method === 'bank_transfer')
<div class="warning-box">
    <p><strong>Note:</strong> For {{ $payment->payment_method === 'cash' ? 'cash' : 'bank transfer' }} payments, please allow 1-2 business days for final verification and processing.</p>
</div>
@endif

<h3>Need Help?</h3>
<p>If you have any questions about this payment or need assistance with anything else, please don't hesitate to contact our support team.</p>

<div class="success-box">
    <p><strong>Thank you for your payment!</strong> We appreciate your promptness and look forward to continuing to serve you.</p>
</div>

<p>Best regards,<br>
Accounts Department<br>
{{ config('app.name') }}</p>
@endsection