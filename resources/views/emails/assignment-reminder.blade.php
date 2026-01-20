@extends('emails.layout')

@section('content')
<h2>Assignment Due Reminder</h2>

<p>Dear {{ $student->name }},</p>

<p>This is a friendly reminder that you have an assignment due in <strong>{{ $hoursUntilDue }} hours</strong>. Please submit your work as soon as possible to avoid late penalties.</p>

<div class="warning-box">
    <h3>⏰ Assignment Due Soon!</h3>
    <table class="details-table">
        <tr>
            <th>Assignment:</th>
            <td>{{ $assignment->title }}</td>
        </tr>
        <tr>
            <th>Class:</th>
            <td>{{ $assignment->batch->name }}</td>
        </tr>
        <tr>
            <th>Due Date:</th>
            <td><strong>{{ $assignment->due_date->format('M d, Y H:i A') }}</strong></td>
        </tr>
        <tr>
            <th>Time Remaining:</th>
            <td>
                <strong style="color: #DC2626;">{{ $assignment->due_date->diffForHumans() }}</strong>
            </td>
        </tr>
    </table>
</div>

@if($assignment->description)
<h3>Assignment Description:</h3>
<div style="background: #F9FAFB; padding: 15px; border-radius: 6px; margin: 15px 0;">
    {!! nl2br(e(Str::limit($assignment->description, 200))) !!}
    @if(strlen($assignment->description) > 200)
        <p><em>... (view full description in the assignment)</em></p>
    @endif
</div>
@endif

<p>Click the button below to submit your assignment now:</p>

<a href="{{ $assignmentUrl }}" class="button">Submit Assignment Now</a>

<h3>Important Reminders:</h3>
<ul>
    <li><strong>Late submissions may receive reduced marks</strong></li>
    <li>Ensure all required files are properly attached</li>
    <li>Review your submission before finalizing</li>
    <li>Contact your teacher if you need an extension</li>
</ul>

<div class="info-box">
    <p><strong>Need Help?</strong> If you're experiencing technical difficulties or have questions about the assignment, please contact your teacher or the support team immediately.</p>
</div>

<p>Don't wait until the last minute - submit your assignment now!</p>

<p>Best regards,<br>
The {{ config('app.name') }} Team</p>
@endsection