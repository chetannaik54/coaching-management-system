@extends('emails.layout')

@section('content')
<h2>
    @if($type === 'new')
        New Assignment Posted
    @elseif($type === 'updated')
        Assignment Updated
    @else
        Assignment Notification
    @endif
</h2>

<p>Dear {{ $student->name }},</p>

@if($type === 'new')
<p>A new assignment has been posted for your class. Please review the details below and submit your work before the due date.</p>
@elseif($type === 'updated')
<p>An assignment in your class has been updated. Please review the changes and ensure your submission meets the new requirements.</p>
@endif

<div class="info-box">
    <h3>Assignment Details:</h3>
    <table class="details-table">
        <tr>
            <th>Title:</th>
            <td>{{ $assignment->title }}</td>
        </tr>
        <tr>
            <th>Subject:</th>
            <td>{{ $assignment->batch->subject ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Class:</th>
            <td>{{ $assignment->batch->name }}</td>
        </tr>
        <tr>
            <th>Posted Date:</th>
            <td>{{ $assignment->created_at->format('M d, Y H:i A') }}</td>
        </tr>
        @if($assignment->due_date)
        <tr>
            <th>Due Date:</th>
            <td>
                <strong>{{ $assignment->due_date->format('M d, Y H:i A') }}</strong>
                @if($assignment->due_date->isPast())
                    <span style="color: #DC2626;">(Overdue)</span>
                @elseif($assignment->due_date->diffInHours() < 24)
                    <span style="color: #D97706;">(Due Soon)</span>
                @endif
            </td>
        </tr>
        @endif
        <tr>
            <th>Max Marks:</th>
            <td>{{ $assignment->max_marks ?? 'Not specified' }}</td>
        </tr>
    </table>
</div>

@if($assignment->description)
<h3>Description:</h3>
<div style="background: #F9FAFB; padding: 15px; border-radius: 6px; margin: 15px 0;">
    {!! nl2br(e($assignment->description)) !!}
</div>
@endif

@if($assignment->instructions)
<h3>Instructions:</h3>
<div style="background: #F0F9FF; padding: 15px; border-radius: 6px; margin: 15px 0;">
    {!! nl2br(e($assignment->instructions)) !!}
</div>
@endif

@if($assignment->due_date && $assignment->due_date->diffInHours() < 48)
<div class="warning-box">
    <p><strong>Reminder:</strong> This assignment is due in {{ $assignment->due_date->diffForHumans() }}. Please submit your work on time to avoid late penalties.</p>
</div>
@endif

<p>Click the button below to view the assignment and submit your work:</p>

<a href="{{ $assignmentUrl }}" class="button">View Assignment</a>

<h3>Submission Guidelines:</h3>
<ul>
    <li>Submit your work before the due date</li>
    <li>Follow the format specified in the instructions</li>
    <li>Ensure all required files are attached</li>
    <li>Double-check your submission before finalizing</li>
</ul>

<p>Good luck with your assignment!</p>

<p>Best regards,<br>
Your Teacher</p>
@endsection