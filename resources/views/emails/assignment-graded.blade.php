@extends('emails.layout')

@section('content')
<h2>Assignment Graded</h2>

<p>Dear {{ $student->name }},</p>

<p>Great news! Your assignment has been graded and feedback is now available. Please review your results and teacher's comments below.</p>

<div class="success-box">
    <h3>📊 Your Results:</h3>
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
            <th>Submitted On:</th>
            <td>{{ $submission->submitted_at->format('M d, Y H:i A') }}</td>
        </tr>
        @if($submission->marks_obtained !== null)
        <tr>
            <th>Marks Obtained:</th>
            <td>
                <strong style="font-size: 18px; color: {{ $submission->marks_obtained >= ($assignment->max_marks * 0.6) ? '#059669' : '#DC2626' }};">
                    {{ $submission->marks_obtained }} / {{ $assignment->max_marks }}
                </strong>
                @if($assignment->max_marks > 0)
                    ({{ round(($submission->marks_obtained / $assignment->max_marks) * 100, 1) }}%)
                @endif
            </td>
        </tr>
        @endif
        <tr>
            <th>Grade:</th>
            <td>
                @php
                    $percentage = $assignment->max_marks > 0 ? ($submission->marks_obtained / $assignment->max_marks) * 100 : 0;
                    $grade = $percentage >= 90 ? 'A+' : ($percentage >= 80 ? 'A' : ($percentage >= 70 ? 'B+' : ($percentage >= 60 ? 'B' : ($percentage >= 50 ? 'C' : 'F'))));
                    $gradeColor = $percentage >= 60 ? '#059669' : '#DC2626';
                @endphp
                <strong style="color: {{ $gradeColor }}; font-size: 18px;">{{ $grade }}</strong>
            </td>
        </tr>
        <tr>
            <th>Graded On:</th>
            <td>{{ $submission->graded_at->format('M d, Y H:i A') }}</td>
        </tr>
    </table>
</div>

@if($submission->feedback)
<h3>Teacher's Feedback:</h3>
<div style="background: #F0F9FF; border-left: 4px solid #3B82F6; padding: 15px; margin: 15px 0;">
    {!! nl2br(e($submission->feedback)) !!}
</div>
@endif

@if($submission->marks_obtained >= ($assignment->max_marks * 0.8))
<div class="success-box">
    <p><strong>🎉 Excellent Work!</strong> You've performed exceptionally well on this assignment. Keep up the great work!</p>
</div>
@elseif($submission->marks_obtained >= ($assignment->max_marks * 0.6))
<div class="info-box">
    <p><strong>👍 Good Job!</strong> You've done well on this assignment. Review the feedback to improve further.</p>
</div>
@else
<div class="warning-box">
    <p><strong>📚 Room for Improvement</strong> Please review the feedback carefully and consider discussing with your teacher for additional support.</p>
</div>
@endif

<p>Click the button below to view your detailed submission and feedback:</p>

<a href="{{ $submissionUrl }}" class="button">View Detailed Results</a>

<h3>Next Steps:</h3>
<ul>
    <li>Review the teacher's feedback carefully</li>
    <li>Identify areas for improvement</li>
    <li>Apply the feedback to future assignments</li>
    @if($submission->marks_obtained < ($assignment->max_marks * 0.6))
    <li>Consider scheduling a meeting with your teacher</li>
    <li>Seek additional help if needed</li>
    @endif
</ul>

<div class="info-box">
    <p><strong>Questions about your grade?</strong> If you have any questions about your results or feedback, please don't hesitate to reach out to your teacher during office hours.</p>
</div>

<p>Keep up the good work and continue learning!</p>

<p>Best regards,<br>
Your Teacher</p>
@endsection