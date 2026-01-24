<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Tests & Exams') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-10xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Active Tests (Can Take Now) -->
            @if(isset($activeTests) && $activeTests->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            <span class="inline-flex items-center">
                                <span class="w-3 h-3 bg-green-500 rounded-full mr-2 animate-pulse"></span>
                                Active Tests - Take Now!
                            </span>
                        </h3>
                        <div class="space-y-4">
                            @foreach($activeTests as $test)
                                <div class="border-2 border-green-200 rounded-lg p-4 bg-green-50 hover:shadow-md transition-shadow">
                                    <div class="flex justify-between items-start mb-3">
                                        <div>
                                            <h4 class="font-semibold text-gray-900">{{ $test->title }}</h4>
                                            <p class="text-sm text-gray-600">{{ $test->batch->name }} • {{ $test->batch->subject }}</p>
                                            <p class="text-sm text-gray-500">Teacher: {{ $test->teacher->name }}</p>
                                        </div>
                                        <div class="text-right">
                                            <span class="px-3 py-1 bg-green-100 text-green-800 text-sm font-medium rounded-full">
                                                ACTIVE
                                            </span>
                                        </div>
                                    </div>

                                    @if($test->description)
                                        <p class="text-gray-700 mb-3">{{ $test->description }}</p>
                                    @endif

                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm text-gray-600 mb-4">
                                        <div>
                                            <span class="font-medium">Ends:</span>
                                            <div class="text-red-600 font-medium">{{ $test->end_time->format('H:i') }}</div>
                                        </div>
                                        <div>
                                            <span class="font-medium">Duration:</span>
                                            <div>{{ $test->duration_minutes }} minutes</div>
                                        </div>
                                        <div>
                                            <span class="font-medium">Total Marks:</span>
                                            <div>{{ $test->total_marks }}</div>
                                        </div>
                                        <div>
                                            <span class="font-medium">Attempts:</span>
                                            <div>{{ $test->attempts->count() }}/{{ $test->max_attempts }}</div>
                                        </div>
                                    </div>

                                    <div class="flex justify-between items-center">
                                        <div class="text-sm text-red-600 font-medium">
                                            Ends {{ $test->end_time->diffForHumans() }}
                                        </div>
                                        <div class="flex space-x-3">
                                            @if($test->attempts->count() < $test->max_attempts)
                                                <a href="{{ route('student.tests.show', $test) }}" class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-700">
                                                    Start Test
                                                </a>
                                            @else
                                                <span class="px-4 py-2 bg-gray-400 text-white text-sm font-medium rounded-md">
                                                    Max Attempts Reached
                                                </span>
                                            @endif
                                            <a href="{{ route('student.tests.show', $test) }}" class="px-4 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50">
                                                View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Upcoming Tests -->
            @if($upcomingTests->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Upcoming Tests</h3>
                        <div class="space-y-4">
                            @foreach($upcomingTests as $test)
                                <div class="border rounded-lg p-4 hover:shadow-md transition-shadow">
                                    <div class="flex justify-between items-start mb-3">
                                        <div>
                                            <h4 class="font-semibold text-gray-900">{{ $test->title }}</h4>
                                            <p class="text-sm text-gray-600">{{ $test->batch->name }} • {{ $test->batch->subject }}</p>
                                            <p class="text-sm text-gray-500">Teacher: {{ $test->teacher->name }}</p>
                                        </div>
                                        <div class="text-right">
                                            <span class="px-3 py-1 bg-blue-100 text-blue-800 text-sm font-medium rounded-full">
                                                {{ ucfirst($test->type) }}
                                            </span>
                                        </div>
                                    </div>

                                    @if($test->description)
                                        <p class="text-gray-700 mb-3">{{ $test->description }}</p>
                                    @endif

                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm text-gray-600 mb-4">
                                        <div>
                                            <span class="font-medium">Date:</span>
                                            <div>{{ $test->start_time->format('M d, Y') }}</div>
                                        </div>
                                        <div>
                                            <span class="font-medium">Time:</span>
                                            <div>{{ $test->start_time->format('H:i') }} - {{ $test->end_time->format('H:i') }}</div>
                                        </div>
                                        <div>
                                            <span class="font-medium">Duration:</span>
                                            <div>{{ $test->duration_minutes }} minutes</div>
                                        </div>
                                        <div>
                                            <span class="font-medium">Total Marks:</span>
                                            <div>{{ $test->total_marks }}</div>
                                        </div>
                                    </div>

                                    <div class="flex justify-between items-center">
                                        <div class="text-sm text-gray-500">
                                            Starts {{ $test->start_time->diffForHumans() }}
                                        </div>
                                        <div class="flex space-x-3">
                                            <a href="{{ route('student.tests.show', $test) }}" class="px-4 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50">
                                                View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Completed Tests -->
            @if(isset($completedTests) && $completedTests->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Completed Tests</h3>
                        <div class="space-y-4">
                            @foreach($completedTests as $test)
                                @php
                                    $attempt = $test->attempts->first();
                                @endphp
                                <div class="border rounded-lg p-4">
                                    <div class="flex justify-between items-start mb-3">
                                        <div>
                                            <h4 class="font-semibold text-gray-900">{{ $test->title }}</h4>
                                            <p class="text-sm text-gray-600">{{ $test->batch->name }} • {{ $test->batch->subject }}</p>
                                            <p class="text-sm text-gray-500">{{ $test->start_time->format('M d, Y - H:i') }}</p>
                                        </div>
                                        <div class="text-right">
                                            @if($attempt)
                                                @if($attempt->status === 'submitted')
                                                    <span class="px-3 py-1 bg-green-100 text-green-800 text-sm font-medium rounded-full">
                                                        Completed
                                                    </span>
                                                    @if($attempt->marks_obtained !== null)
                                                        <div class="text-lg font-bold text-gray-900 mt-1">
                                                            {{ $attempt->marks_obtained }}/{{ $test->total_marks }}
                                                        </div>
                                                        <div class="text-sm text-gray-500">
                                                            {{ round(($attempt->marks_obtained / $test->total_marks) * 100, 1) }}%
                                                        </div>
                                                    @endif
                                                @else
                                                    <span class="px-3 py-1 bg-yellow-100 text-yellow-800 text-sm font-medium rounded-full">
                                                        In Progress
                                                    </span>
                                                @endif
                                            @else
                                                <span class="px-3 py-1 bg-red-100 text-red-800 text-sm font-medium rounded-full">
                                                    Not Attempted
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    @if($attempt && $attempt->status === 'submitted')
                                        <div class="bg-gray-50 rounded-lg p-3 mb-3">
                                            <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                                                <div>
                                                    <span class="font-medium text-gray-700">Time Taken:</span>
                                                    <div class="text-gray-600">{{ $attempt->time_taken_minutes ?? 'N/A' }} minutes</div>
                                                </div>
                                                <div>
                                                    <span class="font-medium text-gray-700">Submitted:</span>
                                                    <div class="text-gray-600">{{ $attempt->submitted_at ? $attempt->submitted_at->format('M d, H:i') : 'N/A' }}</div>
                                                </div>
                                                <div>
                                                    <span class="font-medium text-gray-700">Status:</span>
                                                    <div class="text-gray-600">{{ ucfirst($attempt->status) }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="flex justify-between items-center">
                                        <div class="text-sm text-gray-500">
                                            Duration: {{ $test->duration_minutes }} minutes • {{ $test->total_marks }} marks
                                        </div>
                                        <div class="flex space-x-3">
                                            @if($attempt && $attempt->status === 'submitted')
                                                <a href="{{ route('student.tests.result', [$test, $attempt]) }}" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700">
                                                    View Results
                                                </a>
                                                <a href="{{ route('student.tests.review', [$test, $attempt]) }}" class="px-4 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50">
                                                    Review Answers
                                                </a>
                                            @else
                                                <a href="{{ route('student.tests.show', $test) }}" class="px-4 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-50">
                                                    View Details
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- No Tests State -->
            @if($upcomingTests->count() === 0 && (!isset($activeTests) || $activeTests->count() === 0) && (!isset($completedTests) || $completedTests->count() === 0))
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No Tests Available</h3>
                        <p class="mt-1 text-sm text-gray-500">Your teacher hasn't created any tests yet. Check back later!</p>
                        <div class="mt-6">
                            <a href="{{ route('student.classes') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                                View My Classes
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>