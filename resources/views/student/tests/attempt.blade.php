@extends('layouts.app')

@section('title', 'Taking Test - ' . $attempt->test->title)

@section('content')
<div class="container-fluid">
    <!-- Timer and Header -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card bg-primary text-white">
                <div class="card-body py-3">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h4 class="mb-0">{{ $attempt->test->title }}</h4>
                            <small>{{ $attempt->test->batch->name }} | {{ $attempt->test->total_marks }} marks</small>
                        </div>
                        <div class="col-md-6 text-md-right">
                            <div class="d-flex justify-content-md-end align-items-center">
                                <div class="mr-4">
                                    <h5 class="mb-0" id="timer">
                                        <i class="fas fa-clock"></i> <span id="time-display">Loading...</span>
                                    </h5>
                                    <small>Time Remaining</small>
                                </div>
                                <button type="button" class="btn btn-light btn-sm" onclick="submitTest()">
                                    <i class="fas fa-paper-plane"></i> Submit Test
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Questions -->
        <div class="col-lg-9">
            <div class="card">
                <div class="card-body">
                    @if(count($attempt->test->questions ?? []) > 0)
                        @foreach($attempt->test->questions as $index => $question)
                            <div class="question-card mb-4 p-4 border rounded" data-question="{{ $index }}">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="question-number">Question {{ $index + 1 }}</h5>
                                    <span class="badge badge-primary">{{ $question['marks'] ?? 1 }} marks</span>
                                </div>
                                
                                <div class="question-text mb-3">
                                    {!! nl2br(e($question['question'])) !!}
                                </div>
                                
                                @php
                                    $savedAnswer = $attempt->answers[$index] ?? null;
                                    $questionType = $question['type'] ?? 'multiple_choice';
                                @endphp
                                
                                <div class="answer-section">
                                    @if($questionType === 'multiple_choice')
                                        @foreach($question['options'] ?? [] as $optionIndex => $option)
                                            <div class="form-check mb-2">
                                                <input class="form-check-input answer-input" 
                                                       type="radio" 
                                                       name="question_{{ $index }}" 
                                                       id="q{{ $index }}_option{{ $optionIndex }}"
                                                       value="{{ $optionIndex }}"
                                                       data-question="{{ $index }}"
                                                       {{ $savedAnswer == $optionIndex ? 'checked' : '' }}>
                                                <label class="form-check-label" for="q{{ $index }}_option{{ $optionIndex }}">
                                                    {{ $option }}
                                                </label>
                                            </div>
                                        @endforeach
                                    
                                    @elseif($questionType === 'true_false')
                                        <div class="form-check mb-2">
                                            <input class="form-check-input answer-input" 
                                                   type="radio" 
                                                   name="question_{{ $index }}" 
                                                   id="q{{ $index }}_true"
                                                   value="true"
                                                   data-question="{{ $index }}"
                                                   {{ $savedAnswer === 'true' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="q{{ $index }}_true">
                                                True
                                            </label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input answer-input" 
                                                   type="radio" 
                                                   name="question_{{ $index }}" 
                                                   id="q{{ $index }}_false"
                                                   value="false"
                                                   data-question="{{ $index }}"
                                                   {{ $savedAnswer === 'false' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="q{{ $index }}_false">
                                                False
                                            </label>
                                        </div>
                                    
                                    @elseif($questionType === 'short_answer')
                                        <input type="text" 
                                               class="form-control answer-input" 
                                               name="question_{{ $index }}"
                                               data-question="{{ $index }}"
                                               value="{{ $savedAnswer }}"
                                               placeholder="Enter your answer...">
                                    
                                    @elseif($questionType === 'essay')
                                        <textarea class="form-control answer-input" 
                                                  name="question_{{ $index }}"
                                                  data-question="{{ $index }}"
                                                  rows="5"
                                                  placeholder="Write your answer...">{{ $savedAnswer }}</textarea>
                                    @endif
                                </div>
                                
                                <div class="mt-2">
                                    <small class="text-success save-status" id="save-status-{{ $index }}" style="display: none;">
                                        <i class="fas fa-check"></i> Answer saved
                                    </small>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                            <h5>No Questions Available</h5>
                            <p class="text-muted">This test doesn't have any questions yet.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        
        <!-- Question Navigation -->
        <div class="col-lg-3">
            <div class="card sticky-top">
                <div class="card-header">
                    <h6 class="mb-0">Question Navigation</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($attempt->test->questions ?? [] as $index => $question)
                            <div class="col-4 mb-2">
                                <button type="button" 
                                        class="btn btn-outline-secondary btn-sm w-100 question-nav-btn" 
                                        data-question="{{ $index }}"
                                        id="nav-btn-{{ $index }}">
                                    {{ $index + 1 }}
                                </button>
                            </div>
                        @endforeach
                    </div>
                    
                    <hr>
                    
                    <div class="legend">
                        <div class="d-flex align-items-center mb-2">
                            <div class="btn btn-success btn-sm mr-2" style="width: 20px; height: 20px;"></div>
                            <small>Answered</small>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <div class="btn btn-outline-secondary btn-sm mr-2" style="width: 20px; height: 20px;"></div>
                            <small>Not Answered</small>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <button type="button" class="btn btn-primary btn-block" onclick="submitTest()">
                        <i class="fas fa-paper-plane"></i> Submit Test
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Submit Confirmation Modal -->
<div class="modal fade" id="submitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Submit Test</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to submit your test?</p>
                <p class="text-warning"><strong>Warning:</strong> Once submitted, you cannot change your answers.</p>
                <div id="submission-summary"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form action="{{ route('student.tests.submit', $attempt) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit Test
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let remainingMinutes = {{ $attempt->getRemainingTime() }};
let timerInterval;
let autoSaveTimeout;

$(document).ready(function() {
    // Start timer
    startTimer();
    
    // Update question navigation
    updateQuestionNavigation();
    
    // Auto-save answers
    $('.answer-input').on('change input', function() {
        const questionIndex = $(this).data('question');
        clearTimeout(autoSaveTimeout);
        autoSaveTimeout = setTimeout(() => saveAnswer(questionIndex), 1000);
    });
    
    // Question navigation
    $('.question-nav-btn').click(function() {
        const questionIndex = $(this).data('question');
        scrollToQuestion(questionIndex);
    });
});

function startTimer() {
    updateTimerDisplay();
    
    timerInterval = setInterval(function() {
        remainingMinutes--;
        updateTimerDisplay();
        
        if (remainingMinutes <= 0) {
            clearInterval(timerInterval);
            autoSubmitTest();
        }
    }, 60000); // Update every minute
}

function updateTimerDisplay() {
    const hours = Math.floor(remainingMinutes / 60);
    const minutes = remainingMinutes % 60;
    
    let display = '';
    if (hours > 0) {
        display = `${hours}h ${minutes}m`;
    } else {
        display = `${minutes}m`;
    }
    
    $('#time-display').text(display);
    
    // Change color based on remaining time
    if (remainingMinutes <= 5) {
        $('#timer').removeClass('text-warning').addClass('text-danger');
    } else if (remainingMinutes <= 15) {
        $('#timer').removeClass('text-danger').addClass('text-warning');
    }
}

function saveAnswer(questionIndex) {
    const answerInput = $(`.answer-input[data-question="${questionIndex}"]`);
    let answer = '';
    
    if (answerInput.attr('type') === 'radio') {
        answer = $(`.answer-input[data-question="${questionIndex}"]:checked`).val() || '';
    } else {
        answer = answerInput.val() || '';
    }
    
    $.ajax({
        url: '{{ route("student.tests.save-answer", $attempt) }}',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            question_index: questionIndex,
            answer: answer
        },
        success: function(response) {
            $(`#save-status-${questionIndex}`).show().fadeOut(2000);
            updateQuestionNavigation();
        },
        error: function(xhr) {
            if (xhr.status === 400 && xhr.responseJSON.redirect) {
                window.location.href = xhr.responseJSON.redirect;
            }
        }
    });
}

function updateQuestionNavigation() {
    $('.answer-input').each(function() {
        const questionIndex = $(this).data('question');
        const navBtn = $(`#nav-btn-${questionIndex}`);
        
        let hasAnswer = false;
        if ($(this).attr('type') === 'radio') {
            hasAnswer = $(`.answer-input[data-question="${questionIndex}"]:checked`).length > 0;
        } else {
            hasAnswer = $(this).val().trim() !== '';
        }
        
        if (hasAnswer) {
            navBtn.removeClass('btn-outline-secondary').addClass('btn-success');
        } else {
            navBtn.removeClass('btn-success').addClass('btn-outline-secondary');
        }
    });
}

function scrollToQuestion(questionIndex) {
    const questionCard = $(`.question-card[data-question="${questionIndex}"]`);
    $('html, body').animate({
        scrollTop: questionCard.offset().top - 100
    }, 500);
}

function submitTest() {
    // Count answered questions
    const totalQuestions = {{ count($attempt->test->questions ?? []) }};
    let answeredQuestions = 0;
    
    $('.question-card').each(function() {
        const questionIndex = $(this).data('question');
        const answerInputs = $(this).find('.answer-input');
        
        let hasAnswer = false;
        answerInputs.each(function() {
            if ($(this).attr('type') === 'radio') {
                if ($(this).is(':checked')) hasAnswer = true;
            } else {
                if ($(this).val().trim() !== '') hasAnswer = true;
            }
        });
        
        if (hasAnswer) answeredQuestions++;
    });
    
    const unanswered = totalQuestions - answeredQuestions;
    
    let summaryHtml = `
        <div class="alert alert-info">
            <strong>Submission Summary:</strong><br>
            Total Questions: ${totalQuestions}<br>
            Answered: ${answeredQuestions}<br>
            Unanswered: ${unanswered}
        </div>
    `;
    
    if (unanswered > 0) {
        summaryHtml += `<div class="alert alert-warning">
            You have ${unanswered} unanswered question(s). They will be marked as incorrect.
        </div>`;
    }
    
    $('#submission-summary').html(summaryHtml);
    $('#submitModal').modal('show');
}

function autoSubmitTest() {
    alert('Time is up! Your test will be submitted automatically.');
    window.location.href = '{{ route("student.tests.submit", $attempt) }}';
}

// Prevent accidental page refresh
window.addEventListener('beforeunload', function(e) {
    e.preventDefault();
    e.returnValue = 'Are you sure you want to leave? Your progress may be lost.';
});
</script>
@endpush

@push('styles')
<style>
.question-card {
    transition: all 0.3s ease;
}
.question-card:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
.sticky-top {
    top: 20px;
}
.question-nav-btn {
    transition: all 0.3s ease;
}
</style>
@endpush