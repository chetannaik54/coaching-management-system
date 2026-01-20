@extends('emails.layout')

@section('content')
<h2>{{ $title }}</h2>

<p>Dear {{ $user->name }},</p>

<p>We have an important announcement to share with you. Please read the information below carefully.</p>

<div class="info-box">
    <h3>📢 Announcement Details:</h3>
    <div style="background: white; padding: 15px; border-radius: 6px; margin: 10px 0;">
        {!! nl2br(e($message)) !!}
    </div>
</div>

@if(strpos(strtolower($message), 'urgent') !== false || strpos(strtolower($title), 'urgent') !== false)
<div class="warning-box">
    <p><strong>⚠️ This is an urgent announcement.</strong> Please take immediate action as required.</p>
</div>
@endif

@if(strpos(strtolower($message), 'maintenance') !== false || strpos(strtolower($title), 'maintenance') !== false)
<div class="warning-box">
    <h3>🔧 System Maintenance Notice:</h3>
    <p>Please note that during maintenance periods:</p>
    <ul>
        <li>The system may be temporarily unavailable</li>
        <li>Some features may not work as expected</li>
        <li>Please save your work frequently</li>
        <li>Contact support if you experience issues</li>
    </ul>
</div>
@endif

@if(strpos(strtolower($message), 'holiday') !== false || strpos(strtolower($title), 'holiday') !== false)
<div class="success-box">
    <h3>🎉 Holiday Notice:</h3>
    <p>Please note the following during the holiday period:</p>
    <ul>
        <li>Classes will be suspended as mentioned</li>
        <li>Office hours may be different</li>
        <li>Emergency contact information is available</li>
        <li>Regular schedule will resume as announced</li>
    </ul>
</div>
@endif

<p>For more information or if you have any questions, please visit your dashboard or contact our support team.</p>

<a href="{{ $dashboardUrl }}" class="button">Go to Dashboard</a>

<div class="info-box">
    <h3>Need More Information?</h3>
    <p>If you need clarification or have questions about this announcement:</p>
    <ul>
        <li>Check your dashboard for additional details</li>
        <li>Contact your teacher or administrator</li>
        <li>Reach out to our support team</li>
        <li>Visit our office during business hours</li>
    </ul>
</div>

@if($user->hasRole('student'))
<h3>For Students:</h3>
<ul>
    <li>Share this information with your parents/guardians if necessary</li>
    <li>Check your class schedule for any changes</li>
    <li>Stay updated through official channels</li>
    <li>Contact your class teacher for specific questions</li>
</ul>
@elseif($user->hasRole('teacher'))
<h3>For Teachers:</h3>
<ul>
    <li>Please inform your students about relevant changes</li>
    <li>Update your class schedules accordingly</li>
    <li>Coordinate with administration as needed</li>
    <li>Ensure students are aware of any important deadlines</li>
</ul>
@endif

<div class="success-box">
    <p><strong>Stay Connected:</strong> We'll continue to keep you informed about important updates and changes. Thank you for your attention and cooperation.</p>
</div>

<p>Best regards,<br>
{{ config('app.name') }} Administration</p>

<hr style="margin: 20px 0; border: none; border-top: 1px solid #E5E7EB;">

<p style="font-size: 12px; color: #6B7280;">
    <strong>Important:</strong> This is an official announcement from {{ config('app.name') }}. Please keep this information for your reference.
</p>
@endsection