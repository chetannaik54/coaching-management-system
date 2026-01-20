@extends('layouts.app')

@section('title', 'Test Result - ' . $attempt->test->title)

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Result Header -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-chart-line"></i> Test Result: {{ $attempt->test->title }}
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h5>Test Information</h5>
                            <div class="row">
                                <div class="col-sm-6 mb-2">
                                    <strong>Batch:</strong> {{ $attempt->test->batch->name }}
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <strong>Type:</strong> {{ ucfirst($attempt->test->type) }}
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <strong>Duration:</strong> {{ $attempt->test->duration_minutes }} minutes
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <strong>Total Questions:</strong> {{ count($attempt->test->questions ?? []) }}
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <strong>Started At:</strong> {{ $attempt->started_at->format('M d, Y h:i A') }}
                                </div>
                                <div class="col-sm-6 mb-2">
                                    <strong>Submitted At:</strong> {{ $attempt->submitted_at->format('M d, Y h:i A') }}
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="text-center">
                                <div class="mb-3">
                                    @php
                                        $percentage = $attempt->getPercentage();
                                        $gradeClass = $percentage >= 80 ? 'success' : ($percentage >= 60 ? 'warning' : 'danger');
                                    @endphp
                                    <div class="display-4 text-{{ $gradeClass }}">{{ $percentage }}%</div>
                                    <h5 class="text-{{ $gradeClass }}">
                                        {{ $attempt->marks_obtained }}/{{ $attempt->test->total_marks }} marks
                                    </h5>
                                </div>
                                
                                <div class="mb-2">
                                    <strong>Time Taken:</strong><br>
                                    {{ $attempt->time_taken_minutes }} minutes
                                </div>
                                
                                <div class="mb-2">
                                    <strong>Status:</strong><br>
                                    @if($attempt->status === 'submitted')
                                        <span class="badge badge-success">Submitted</span>
                                    @elseif($attempt->status === 'auto_submitted')
                                        <span class="badge badge-warning">Auto-Submitted</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Performance Summary -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-question-circle fa-2x text-info mb-2"></i>
                            <h5>{{ count($attempt->test->questions ?? []) }}</h5>
                            <small class="text-muted">Total Questions</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <h5 id="correct-count">-</h5>
                            <small class="text-muted">Correct Answers</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-times-circle fa-2x text-danger mb-2"></i>
                            <h5 id="incorrect-count">-</h5>
                            <small class="text-muted">Incorrect Answers</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="fas fa-minus-circle fa-2x text-warning mb-2"></i>
                            <h5 id="unanswered-count">-</h5>
                            <small class="text-muted">Unanswered</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Detailed Results -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-list"></i> Detailed Results
                        <small class="text-muted">(Click on questions to see details)</small>
                    </h5>
                </div>
                <div class="card-body">
                    @if(count($attempt->test->questions ?? []) > 0)
                        <div class="accordion" id="questionsAccordion">
                            @php
                                $correctCount = 0;
                                $incorrectCount = 0;
                                $unansweredCount = 0;
                            @endphp
                            
                            @foreach($attempt->test->questions as $index => $question)
                                @php
                                    $studentAnswer = $attempt->answers[$index] ?? null;
                                    $correctAnswer = $question['correct_answer'] ?? null;
                                    $questionType = $question['type'] ?? 'multiple_choice';
                                    
                                    $isCorrect = false;
                                    $isAnswered = !is_null($studentAnswer) && $studentAnswer !== '';
                                    
                                    if ($isAnswered && $correctAnswer) {
                                        switch ($questionType) {
                                            case 'multiple_choice':
                                            case 'true_false':
                                                $isCorrect = $studentAnswer === $correctAnswer;
                                                break;
                                            case 'short_answer':
                                                $isCorrect = strtolower(trim($studentAnswer)) === strtolower(trim($correctAnswer));
                                                break;
                                            case 'essay':
                                                $isCorrect = false; // Essays need manual grading
                                                break;
                                            default:
                                                $isCorrect = $studentAnswer === $correctAnswer;
                                        }
                                    }
                                    
                                    if (!$isAnswered) {
                                        $unansweredCount++;
                                        $statusClass = 'warning';
                                        $statusIcon = 'minus-circle';
                                        $statusText = 'Unanswered';
                                    } elseif ($isCorrect) {
                                        $correctCount++;
                                        $statusClass = 'success';
                                        $statusIcon = 'check-circle';
                                        $statusText = 'Correct';
                                    } else {
                                        $incorrectCount++;
                                        $statusClass = 'danger';
                                        $statusIcon = 'times-circle';
                                        $statusText = 'Incorrect';
                                    }
                                @endphp
                                
                                <div class="card mb-2">
                                    <div class="card-header p-0">
                                        <button class="btn btn-link w-100 text-left p-3" type="button" data-toggle="collapse" data-target="#question{{ $index }}">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong>Question {{ $index + 1 }}</strong>
                                                    <span class="ml-2 badge badge-primary">{{ $question['marks'] ?? 1 }} marks</span>
                                                </div>
                                                <div>
                                                    <span class="badge badge-{{ $statusClass }}">
                                                        <i class="fas fa-{{ $statusIcon }}"></i> {{ $statusText }}
                                                    </span>
                                                </div>
                                            </div>
                                        </button>
                                    </div>
                                    <div id="question{{ $index }}" class="collapse" data-parent="#questionsAccordion">
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <strong>Question:</strong>
                                                <div class="mt-1">{!! nl2br(e($question['question'])) !!}</div>
                                            </div>
                                            
                                            @if($questionType === 'multiple_choice')
                                                <div class="mb-3">
                                                    <strong>Options:</strong>
                                                    <div class="mt-1">
                                                        @foreach($question['options'] ?? [] as $optionIndex => $option)
                                                            <div class="form-check">
                                                                <label class="form-check-label 
                                                                    {{ $studentAnswer == $optionIndex ? 'font-weight-bold text-primary' : '' }}
                                                                    {{ $correctAnswer == $optionIndex ? 'text-success' : '' }}">
                                                                    {{ chr(65 + $optionIndex) }}. {{ $option }}
                                                                    @if($studentAnswer == $optionIndex)
                                                                        <span class="badge badge-primary ml-1">Your Answer</span>
                                                                    @endif
                                                                    @if($correctAnswer == $optionIndex)
                                                                        <span class="badge badge-success ml-1">Correct Answer</span>
                                                                    @endif
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @elseif($questionType === 'true_false')
                                                <div class="mb-3">
                                                    <strong>Your Answer:</strong> 
                                                    <span class="badge badge-primary">{{ $studentAnswer ? ucfirst($studentAnswer) : 'Not answered' }}</span>
                                                </div>
                                                <div class="mb-3">
                                                    <strong>Correct Answer:</strong> 
                                                    <span class="badge badge-success">{{ $correctAnswer ? ucfirst($correctAnswer) : 'Not specified' }}</span>
                                                </div>
                                            @elseif($questionType === 'short_answer')
                                                <div class="mb-3">
                                                    <strong>Your Answer:</strong>
                                                    <div class="mt-1 p-2 bg-light border rounded">
                                                        {{ $studentAnswer ?: 'Not answered' }}
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <strong>Correct Answer:</strong>
                                                    <div class="mt-1 p-2 bg-success-light border border-success rounded">
                                                        {{ $correctAnswer ?: 'Not specified' }}
                                                    </div>
                                                </div>
                                            @elseif($questionType === 'essay')
                                                <div class="mb-3">
                                                    <strong>Your Answer:</strong>
                                                    <div class="mt-1 p-2 bg-light border rounded">
                                                        {{ $studentAnswer ?: 'Not answered' }}
                                                    </div>
                                                </div>
                                                <div class="alert alert-info">
                                                    <i class="fas fa-info-circle"></i> Essay questions require manual grading by your teacher.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                            <h5>No Questions Available</h5>
                            <p class="text-muted">This test doesn't have any questions.</p>
                        </div>
                    @endif
                </div>
            </div>
            
            <!-- Actions -->
            <div class="text-center mt-4 mb-4">
                <a href="{{ route('student.tests.index') }}" class="btn btn-primary btn-lg">
                    <i class="fas fa-arrow-left"></i> Back to Tests
                </a>
                <button class="btn btn-outline-secondary btn-lg ml-2" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Result
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Update summary counts
    $('#correct-count').text({{ $correctCount ?? 0 }});
    $('#incorrect-count').text({{ $incorrectCount ?? 0 }});
    $('#unanswered-count').text({{ $unansweredCount ?? 0 }});
});
</script>
@endpush

@push('styles')
<style>
.bg-success-light {
    background-color: #d4edda !important;
}

@media print {
    .btn, .card-header button {
        display: none !important;
    }
    .collapse {
        display: block !important;
    }
}
</style>
@endpush