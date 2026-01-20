@extends('emails.layout')

@section('content')
<h2>Fee Payment Reminder</h2>

<p>Dear {{ $student->name }},</p>

<p>This is a friendly reminder that you have an outstanding fee payment that is due in <strong>{{ $daysUntilDue }} days</strong>. Please make your payment as soon as possible to avoid any late fees or service interruptions.</p>

<div class="warning-box">
    <h3>💳 Payment Due Soon!</h3>
    <table class="details-table">
        <tr>
            <th>Fee Type:</th>
            <td>{{ $fee->name }}</td>
        </tr>
        <tr>
            <th>Description:</th>
            <td>{{ $fee->description }}</td>
        </tr>
        <tr>
            <th>Amount Due:</th>
            <td><strong style="font-size: 18px; color: #DC2626;">₹{{ number_format($remainingAmount, 2) }}</strong></td>
        </tr>
        <tr>
            <th>Fee Category:</th>
            <td>{{ ucfirst($fee->type) }}</td>
        </tr>
        <tr>
            <th>Status:</th>
            <td>
                @if($fee->is_mandatory)
                    <span style="color: #DC2626; font-weight: bold;">Mandatory</span>
                @else
                    <span style="color: #059669;">Optional</span>
                @endif
            </td>
        </tr>
    </table>
</div>

@if($daysUntilDue <= 3)
<div class="warning-box">
    <p><strong>⚠️ Urgent:</strong> This payment is due very soon. Please make your payment immediately to avoid late fees.</p>
</div>
@endif

<h3>Payment Options Available:</h3>
<ul>
    <li><strong>Online Payment:</strong> Pay instantly using credit/debit card, net banking, or UPI</li>
    <li><strong>Cash Payment:</strong> Visit our office during business hours</li>
    <li><strong>Bank Transfer:</strong> Transfer directly to our bank account</li>
</ul>

<p>Click the button below to make your payment now:</p>

<a href="{{ $paymentUrl }}" class="button">Pay Now</a>

<div class="info-box">
    <h3>Why Pay on Time?</h3>
    <ul>
        <li>Avoid late payment penalties</li>
        <li>Ensure uninterrupted access to services</li>
        <li>Maintain good payment history</li>
        <li>Avoid account suspension</li>
    </ul>
</div>

<h3>Payment Benefits:</h3>
<ul>
    <li><strong>Instant Confirmation:</strong> Receive immediate payment confirmation</li>
    <li><strong>Digital Receipt:</strong> Download PDF receipt for your records</li>
    <li><strong>Secure Processing:</strong> All payments are processed securely</li>
    <li><strong>Multiple Options:</strong> Choose from various payment methods</li>
</ul>

@if($fee->is_mandatory)
<div class="warning-box">
    <p><strong>Important:</strong> This is a mandatory fee. Failure to pay on time may result in suspension of services or access to facilities.</p>
</div>
@endif

<div class="info-box">
    <p><strong>Need Help?</strong> If you're experiencing financial difficulties or have questions about your fee, please contact our accounts department. We may be able to arrange a payment plan.</p>
</div>

<p>Thank you for your prompt attention to this matter.</p>

<p>Best regards,<br>
Accounts Department<br>
{{ config('app.name') }}</p>
@endsection