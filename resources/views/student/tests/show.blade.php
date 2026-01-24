<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $test->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 bg-white border-b border-gray-200">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                        <div class="lg:col-span-2">
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">Test Information</h3>
                            <p class="text-gray-600 mb-4">{{ $test->description }}</p>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <span class="text-sm font-medium text-gray-500">Batch</span>
                                    <p class="text-sm text-gray-900">{{ $test->batch->name }}</p>
                                </div>
                                <div>
                                    <span class="text-sm font-medium text-gray-500">Type</span>
                                    <p class="text-sm text-gray-900">{{ ucfirst($test->type) }}</p>
                                </div>
                                <div>
                                    <span class="text-sm font-medium text-gray-500">Duration</span>
                                    <p class="text-sm text-gray-900">{{ $test->duration_minutes }} minutes</p>
                                </div>
                                <div>
                                    <span class="text-sm font-medium text-gray-500">Total Marks</span>
                                    <p class="text-sm text-gray-900">{{ $test->total_marks }} marks</p>
                                </div>
                                <div>
                                    <span class="text-sm font-medium text-gray-500">Questions</span>
                                    <p class="text-sm text-gray-900">{{ $test->testQuestions->count() }} questions</p>
                                </div>
                                <div>
                                    <span class="text-sm font-medium text-gray-500">Teacher</span>
                                    <p class="text-sm text-gray-900">{{ $test->teacher->name }}</p>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4 class="font-semibold text-gray-900 mb-3 text-center">Test Schedule</h4>
                                <div class="text-center space-y-2">
                                    <div class="text-sm">
                                        <span class="font-medium">{{ $test->start_time->format('M d, Y') }}</span>
                                    </div>
                                    <div class="text-sm text-gray-600">
                                        {{ $test->start_time->format('h:i A') }} - {{ $test->end_time->format('h:i A') }}
                                    </div>
                                    
                                    @if($test->isActive())
                                        <div class="bg-green-100 text-green-800 px-3 py-2 rounded-md text-sm font-medium">
                                            🟢 Test is Active Now!
                                        </div>
                                    @elseif($test->isUpcoming())
                                        <div class="bg-yellow-100 text-yellow-800 px-3 py-2 rounded-md text-sm font-medium">
                                            ⏳ Starts {{ $test->start_time->diffForHumans() }}
                                        </div>
                                    @else
                                        <div class="bg-gray-100 text-gray-800 px-3 py-2 rounded-md text-sm font-medium">
                                            ❌ Test has ended
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    @if($attempt)
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                            <h4 class="font-semibold text-blue-900 mb-2">Your Attempt Status</h4>
                            @if($attempt->isCompleted())
                                <p class="text-blue-800 mb-2">You have already completed this test.</p>
                                <div class="text-sm text-blue-700">
                                    <p><strong>Score:</strong> {{ $attempt->marks_obtained }}/{{ $test->total_marks }} ({{ $attempt->getPercentage() }}%)</p>
                                    <p><strong>Submitted:</strong> {{ $attempt->submitted_at->format('M d, Y h:i A') }}</p>
                                </div>
                            @else
                                <p class="text-blue-800 mb-2">You have an incomplete attempt for this test.</p>
                                <div class="text-sm text-blue-700">
                                    <p><strong>Started:</strong> {{ $attempt->started_at->format('M d, Y h:i A') }}</p>
                                    <p><strong>Remaining Time:</strong> {{ $attempt->getRemainingTime() }} minutes</p>
                                </div>
                            @endif
                        </div>
                    @endif
                    
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                        <h4 class="font-semibold text-yellow-900 mb-3">⚠️ Important Instructions</h4>
                        <ul class="text-sm text-yellow-800 space-y-1">
                            <li>• Make sure you have a stable internet connection</li>
                            <li>• The test will auto-submit when time expires</li>
                            <li>• You can save answers and come back during the test duration</li>
                            <li>• Once submitted, you cannot change your answers</li>
                            <li>• Do not refresh the page during the test</li>
                            <li>• Contact your teacher if you face any technical issues</li>
                        </ul>
                    </div>
                </div>
                
                <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 text-center">
                    @if($attempt && $attempt->isCompleted())
                        <a href="{{ route('student.tests.result', [$test, $attempt]) }}" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 mr-3">
                            📊 View Your Result
                        </a>
                        <a href="{{ route('student.tests.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            ← Back to Tests
                        </a>
                    @elseif($attempt && !$attempt->isCompleted())
                        @if($attempt->getRemainingTime() > 0)
                            <a href="{{ route('student.tests.take', [$test, $attempt]) }}" class="inline-flex items-center px-4 py-2 bg-yellow-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-700 mr-3">
                                ▶️ Resume Test ({{ $attempt->getRemainingTime() }} min left)
                            </a>
                        @else
                            <div class="bg-red-100 text-red-800 px-4 py-2 rounded-md text-sm font-medium mb-3">
                                ❌ Time has expired for this test
                            </div>
                        @endif
                        <a href="{{ route('student.tests.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            ← Back to Tests
                        </a>
                    @elseif($test->isActive() && $canAttempt)
                        <form action="{{ route('student.tests.start', $test) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 mr-3" onclick="return confirm('Are you ready to start the test? Make sure you have enough time to complete it.')">
                                🚀 Start Test Now
                            </button>
                        </form>
                        <a href="{{ route('student.tests.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            ← Back to Tests
                        </a>
                    @elseif($test->isUpcoming())
                        <button class="inline-flex items-center px-4 py-2 bg-gray-400 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest cursor-not-allowed mr-3" disabled>
                            ⏰ Test Not Started Yet
                        </button>
                        <a href="{{ route('student.tests.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            ← Back to Tests
                        </a>
                    @else
                        <button class="inline-flex items-center px-4 py-2 bg-gray-400 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest cursor-not-allowed mr-3" disabled>
                            ❌ Test Has Ended
                        </button>
                        <a href="{{ route('student.tests.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            ← Back to Tests
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>