@extends('emails.layout')

@section('content')
<h2>Student Attendance Alert</h2>

<p>Dear {{ $student->guardian_name }},</p>

<p>We hope this message finds you well. We're writing to inform you about your ward's attendance status, which requires your attention and support.</p>

<div class="warning-box">
    <h3>⚠️ Attendance Report for {{ $student->name }}:</h3>
    <table class="details-table">
        <tr>
            <th>Student Name:</th>
            <td><strong>{{ $student->name }}</strong></td>
        </tr>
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
                    <span style="color: #059669; font-weight: bold;">Satisfactory</span>
                @elseif($attendancePercentage >= ($threshold - 10))
                    <span style="color: #D97706; font-weight: bold;">Needs Improvement</span>
                @else
                    <span style="color: #DC2626; font-weight: bold;">Critical - Immediate Action Required</span>
                @endif
            </td>
        </tr>
    </table>
</div>

@if($attendancePercentage < ($threshold - 15))
<div class="warning-box">
    <p><strong>🚨 Urgent Attention Required:</strong> Your ward's attendance is critically low and may affect their academic progress and exam eligibility.</p>
</div>
@endif

<h3>Impact of Low Attendance:</h3>
<ul>
    <li><strong>Academic Performance:</strong> Missing classes affects understanding of concepts</li>
    <li><strong>Exam Eligibility:</strong> May become ineligible for examinations</li>
    <li><strong>Course Completion:</strong> Risk of not meeting course requirements</li>
    <li><strong>Peer Learning:</strong> Missing out on collaborative learning opportunities</li>
</ul>

<h3>How You Can Help:</h3>
<ol>
    <li><strong>Monitor Daily Attendance:</strong> Ensure your ward attends all classes</li>
    <li><strong>Establish Routine:</strong> Help create a consistent daily schedule</li>
    <li><strong>Communication:</strong> Stay in touch with teachers and school administration</li>
    <li><strong>Address Issues:</strong> Identify and resolve any barriers to attendance</li>
    <li><strong>Motivation:</strong> Encourage and support your ward's education</li>
</ol>

@if($attendancePercentage < 60)
<div class="warning-box">
    <h3>⚠️ Potential Consequences:</h3>
    <p>If attendance doesn't improve immediately, your ward may face:</p>
    <ul>
        <li>Examination debarment</li>
        <li>Academic probation</li>
        <li>Course repetition</li>
        <li>Impact on overall academic record</li>
    </ul>
</div>
@endif

<div class="info-box">
    <h3>Support Available:</h3>
    <p>We're here to help. Please feel free to contact:</p>
    <ul>
        <li><strong>Class Teacher:</strong> For daily academic updates</li>
        <li><strong>Student Counselor:</strong> For guidance and support</li>
        <li><strong>Administration Office:</strong> For policy clarifications</li>
    </ul>
</div>

<h3>Recommended Actions:</h3>
<ul>
    <li>Schedule a meeting with the class teacher</li>
    <li>Review and address any personal challenges</li>
    <li>Ensure reliable transportation arrangements</li>
    <li>Monitor daily attendance going forward</li>
    <li>Encourage participation in school activities</li>
</ul>

<div class="success-box">
    <p><strong>Partnership in Education:</strong> We believe that with your support and our guidance, your ward can overcome this challenge and achieve academic success.</p>
</div>

<p>Please don't hesitate to reach out to us if you need any assistance or have concerns about your ward's education. We're committed to working together for their success.</p>

<p>Thank you for your attention to this matter.</p>

<p>Best regards,<br>
Academic Department<br>
{{ config('app.name') }}</p>

<hr style="margin: 20px 0; border: none; border-top: 1px solid #E5E7EB;">

<p style="font-size: 12px; color: #6B7280;">
    <strong>Contact Information:</strong><br>
    Email: {{ config('mail.from.address') }}<br>
    This is an automated message regarding your ward's academic progress.
</p>
@endsection