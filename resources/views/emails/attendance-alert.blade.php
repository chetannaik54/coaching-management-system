@extends('emails.layout')

@section('content')
<h2>Attendance Alert</h2>

<p>Dear {{ $student->name }},</p>

<p>We're writing to inform you that your current attendance percentage has fallen below our recommended threshold. Regular attendance is crucial for your academic success, and we want to help you get back on track.</p>

<div class="warning-box">
    <h3>⚠️ Attendance Status:</h3>
    <table class="details-table">
        <tr>
            <th>Current Attendance:</th>
            <td>
                <strong style="font-size: 18px; color: {{ $attendancePercentage >= $threshold ? '#059669' : '#DC2626' }};">
                    {{ number_format($attendancePercentage, 1) }}%
                </strong>
            </td>
        </tr>
        <tr>
            <th>Required Minimum:</th>
            <td><strong>{{ $threshold }}%</strong></td>
        </tr>
        <tr>
            <th>Status:</th>
            <td>
                @if($attendancePercentage >= $threshold)
                    <span style="color: #059669; font-weight: bold;">Good</span>
                @elseif($attendancePercentage >= ($threshold - 10))
                    <span style="color: #D97706; font-weight: bold;">Below Average</span>
                @else
                    <span style="color: #DC2626; font-weight: bold;">Critical</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Gap to Cover:</th>
            <td>
                @if($attendancePercentage < $threshold)
                    <strong style="color: #DC2626;">{{ number_format($threshold - $attendancePercentage, 1) }}%</strong>
                @else
                    <span style="color: #059669;">On Track</span>
                @endif
            </td>
        </tr>
    </table>
</div>

@if($attendancePercentage < ($threshold - 15))
<div class="warning-box">
    <p><strong>🚨 Critical Alert:</strong> Your attendance is significantly below the required minimum. Immediate action is needed to avoid academic consequences.</p>
</div>
@elseif($attendancePercentage < $threshold)
<div class="warning-box">
    <p><strong>⚠️ Action Required:</strong> Your attendance needs improvement to meet the minimum requirement.</p>
</div>
@endif

<h3>Why Attendance Matters:</h3>
<ul>
    <li><strong>Academic Performance:</strong> Regular attendance directly impacts learning outcomes</li>
    <li><strong>Course Requirements:</strong> Minimum attendance is required for course completion</li>
    <li><strong>Exam Eligibility:</strong> Low attendance may affect exam participation</li>
    <li><strong>Peer Learning:</strong> Class discussions and group activities enhance understanding</li>
</ul>

<h3>Immediate Action Steps:</h3>
<ol>
    <li><strong>Attend All Upcoming Classes:</strong> Don't miss any more sessions</li>
    <li><strong>Speak with Your Teacher:</strong> Discuss your situation and get support</li>
    <li><strong>Review Missed Content:</strong> Catch up on topics covered in your absence</li>
    <li><strong>Set Reminders:</strong> Use calendar alerts to avoid missing classes</li>
</ol>

<p>Click the button below to view your detailed attendance record:</p>

<a href="{{ $dashboardUrl }}" class="button">View Attendance Details</a>

@if($attendancePercentage < 50)
<div class="warning-box">
    <h3>⚠️ Academic Consequences:</h3>
    <p>Please note that continued low attendance may result in:</p>
    <ul>
        <li>Ineligibility for examinations</li>
        <li>Academic probation</li>
        <li>Course repetition requirements</li>
        <li>Impact on academic standing</li>
    </ul>
</div>
@endif

<div class="info-box">
    <h3>Need Support?</h3>
    <p>If you're facing challenges that are affecting your attendance, please reach out to:</p>
    <ul>
        <li><strong>Your Class Teacher:</strong> For academic support and guidance</li>
        <li><strong>Student Counselor:</strong> For personal or academic counseling</li>
        <li><strong>Administration:</strong> For policy-related questions</li>
    </ul>
</div>

<h3>Tips for Better Attendance:</h3>
<ul>
    <li>Set a consistent daily routine</li>
    <li>Prepare for classes the night before</li>
    <li>Use public transport or arrange reliable transportation</li>
    <li>Inform teachers in advance if you must miss a class</li>
    <li>Join study groups to stay motivated</li>
</ul>

<p>We believe in your potential and want to see you succeed. Please take immediate action to improve your attendance and don't hesitate to seek help if needed.</p>

<p>Best regards,<br>
Academic Department<br>
{{ config('app.name') }}</p>
@endsection