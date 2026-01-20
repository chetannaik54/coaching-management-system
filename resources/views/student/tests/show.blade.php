@extends('layouts.app')

@section('title', 'Test Details - ' . $test->title)

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-clipboard-list"></i> {{ $test->title }}
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <h5>Test Information</h5>
                            <p class="text-muted">{{ $test->description }}</p>
                            
                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <strong>Batch:</strong><br>
                                    <span class="badge badge-primary">{{ $test->batch->name }}</span>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <strong>Type:</strong><br>
                                    <span class="badge badge-info">{{ ucfirst($test->type) }}</span>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <strong>Duration:</strong><br>
                                    <i class="fas fa-clock text-warning"></i> {{ $test->duration_minutes }} minutes
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <strong>Total Marks:</strong><br>
                                    <i class="fas fa-star text-success"></i> {{ $test->total_marks }} marks
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <strong>Questions:</strong><br>
                                    <i class="fas fa-question-circle text-info"></i> {{ count($test->questions ?? []) }} questions
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <strong>Teacher:</strong><br>
                                    <i class="fas fa-user text-primary"></i> {{ $test->teacher->name }}
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h5>Test Schedule</h5>
                                    <div class="mb-2">
                                        <i class="fas fa-calendar-alt text-primary"></i>
                                        <strong>{{ $test->start_time->format('M d, Y') }}</strong>
                                    </div>
                                    <div class="mb-2">
                                        <i class="fas fa-clock text-success"></i>
                                        {{ $test->start_time->format('h:i A') }} - {{ $test->end_time->format('h:i A') }}
                                    </div>
                                    
                                    @if($test->isActive())
                                        <div class="alert alert-success mt-3">
                                            <i class="fas fa-play-circle"></i> Test is Active Now!
                                        </div>
                                    @elseif($test->isUpcoming())
                                        <div class="alert alert-warning mt-3">
                                            <i class="fas fa-hourglass-half"></i> 
                                            Starts {{ $test->start_time->diffForHumans() }}
                                        </div>
                                    @else
                                        <div class="alert alert-secondary mt-3">
                                            <i class="fas fa-times-circle"></i> Test has ended
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    @if($attempt)
                        <div class="alert alert-info">
                            <h5><i class="fas fa-info-circle"></i> Your Attempt Status</h5>
                            @if($attempt->isCompleted())
                                <p class="mb-2">You have already completed this test.</p>
                                <p class="mb-0">
                                    <strong>Score:</strong> {{ $attempt->marks_obtained }}/{{ $test->total_marks }} 
                                    ({{ $attempt->getPercentage() }}%)
                                </p>
                                <p class="mb-0">
                                    <strong>Submitted:</strong> {{ $attempt->submitted_at->format('M d, Y h:i A') }}
                                </p>
                            @else
                                <p class="mb-2">You have an incomplete attempt for this test.</p>
                                <p class="mb-0">
                                    <strong>Started:</strong> {{ $attempt->started_at->format('M d, Y h:i A') }}
                                </p>
                                <p class="mb-0">
                                    <strong>Remaining Time:</strong> {{ $attempt->getRemainingTime() }} minutes
                                </p>
                            @endif
                        </div>
                    @endif
                    
                    <div class="card bg-light">
                        <div class="card-body">
                            <h5><i class="fas fa-exclamation-triangle text-warning"></i> Important Instructions</h5>
                            <ul class="mb-0">
                                <li>Make sure you have a stable internet connection</li>
                                <li>The test will auto-submit when time expires</li>
                                <li>You can save answers and come back during the test duration</li>
                                <li>Once submitted, you cannot change your answers</li>
                                <li>Do not refresh the page during the test</li>
                                <li>Contact your teacher if you face any technical issues</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="card-footer text-center">
                    @if($attempt && $attempt->isCompleted())
                        <a href="{{ route('student.tests.result', $attempt) }}" class="btn btn-primary btn-lg">
                            <i class="fas fa-chart-line"></i> View Your Result
                        </a>
                        <a href="{{ route('student.tests.index') }}" class="btn btn-outline-secondary btn-lg ml-2">
                            <i class="fas fa-arrow-left"></i> Back to Tests
                        </a>
                    @elseif($attempt && !$attempt->isCompleted())
                        @if($attempt->getRemainingTime() > 0)
                            <a href="{{ route('student.tests.attempt', $attempt) }}" class="btn btn-warning btn-lg">
                                <i class="fas fa-play"></i> Resume Test ({{ $attempt->getRemainingTime() }} min left)
                            </a>
                        @else
                            <div class="alert alert-danger">
                                <i class="fas fa-times-circle"></i> Time has expired for this test
                            </div>
                        @endif
                        <a href="{{ route('student.tests.index') }}" class="btn btn-outline-secondary btn-lg ml-2">
                            <i class="fas fa-arrow-left"></i> Back to Tests
                        </a>
                    @elseif($test->isActive())
                        <form action="{{ route('student.tests.start', $test) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-lg" onclick="return confirm('Are you ready to start the test? Make sure you have enough time to complete it.')">
                                <i class="fas fa-play-circle"></i> Start Test Now
                            </button>
                        </form>
                        <a href="{{ route('student.tests.index') }}" class="btn btn-outline-secondary btn-lg ml-2">
                            <i class="fas fa-arrow-left"></i> Back to Tests
                        </a>
                    @elseif($test->isUpcoming())
                        <button class="btn btn-secondary btn-lg" disabled>
                            <i class="fas fa-clock"></i> Test Not Started Yet
                        </button>
                        <a href="{{ route('student.tests.index') }}" class="btn btn-outline-secondary btn-lg ml-2">
                            <i class="fas fa-arrow-left"></i> Back to Tests
                        </a>
                    @else
                        <button class="btn btn-outline-secondary btn-lg" disabled>
                            <i class="fas fa-times-circle"></i> Test Has Ended
                        </button>
                        <a href="{{ route('student.tests.index') }}" class="btn btn-outline-secondary btn-lg ml-2">
                            <i class="fas fa-arrow-left"></i> Back to Tests
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection